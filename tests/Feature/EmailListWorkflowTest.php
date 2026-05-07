<?php

namespace Tests\Feature;

use App\Livewire\Client\EmailContactManager;
use App\Livewire\Client\EmailListWorkspace;
use App\Models\Client;
use App\Models\Company;
use App\Models\EmailContact;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class EmailListWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_service_imports_contacts_and_can_create_a_list(): void
    {
        $this->seed();

        [, $client] = $this->seededAccountAndCompany();
        $upload = UploadedFile::fake()->createWithContent('contacts.csv', implode("\n", [
            'Name,Email,Category',
            'Casey,casey@example.com,Product',
            'Jordan,jordan@example.com,Sales',
            'Casey Two,CASEY@example.com,Growth',
        ]));

        $result = app(ImportService::class)->importContacts($client, $upload, 'Imported Contacts');
        $list = $result['list'];

        $this->assertNotNull($list);
        $this->assertSame('Imported Contacts', $list->name);
        $this->assertSame(3, $result['imported_count']);
        $this->assertSame(2, $list->contacts()->count());
        $this->assertDatabaseHas('imports', [
            'company_id' => $client->id,
            'name' => 'Imported Contacts',
        ]);

        $casey = EmailContact::query()
            ->where('company_id', $client->id)
            ->where('email', 'casey@example.com')
            ->firstOrFail();

        $this->assertSame('Casey / Casey Two', $casey->name);
        $this->assertSame('Product / Growth', data_get($casey->extra_data, 'category'));
    }

    public function test_create_list_from_contacts_attaches_existing_master_contacts(): void
    {
        $this->seed();

        [, $client] = $this->seededAccountAndCompany();
        $contactIds = $client->emailContacts()->take(2)->pluck('id')->all();

        $list = app(ImportService::class)->createListFromContacts($client, 'Filtered Audience', $contactIds);

        $this->assertSame('Filtered Audience', $list->name);
        $this->assertSame(2, $list->contacts()->count());
    }

    public function test_contact_manager_can_create_list_from_selected_contacts(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $selectedIds = $client->emailContacts()->orderBy('id')->take(2)->pluck('id')->map(fn ($id): string => (string) $id)->all();

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        Livewire::test(EmailContactManager::class)
            ->set('selectedContactIds', $selectedIds)
            ->call('openCreateListModal', 'selected')
            ->set('newListName', 'Selected Audience')
            ->set('createListSource', 'selected')
            ->call('createList')
            ->assertHasNoErrors();

        $list = $client->fresh()->emailLists()->where('name', 'Selected Audience')->first();

        $this->assertNotNull($list);
        $this->assertSame(2, $list->contacts()->count());
        $this->assertEqualsCanonicalizing(
            array_map('intval', $selectedIds),
            $list->contacts()->pluck('contacts.id')->map(fn ($id): int => (int) $id)->all(),
        );
    }

    public function test_upload_without_selected_list_creates_company_scoped_list_from_file_name(): void
    {
        $this->seed();

        [$account] = $this->seededAccountAndCompany();
        $company = Company::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'name' => 'Upload Company Two',
        ]);
        $company->emailLists()->create(['name' => 'company-two-contacts']);

        $upload = UploadedFile::fake()->createWithContent('company-two-contacts.csv', implode("\n", [
            'Name,Email,Category',
            'Same Email,same@example.com,Beta',
            'Second Person,second@example.com,Beta',
        ]));

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $company->id]);

        Livewire::test(EmailContactManager::class)
            ->set('upload', $upload)
            ->call('saveUploadedContacts')
            ->assertHasNoErrors();

        $createdList = $company->fresh()->emailLists()->where('name', 'company-two-contacts 2')->first();

        $this->assertNotNull($createdList);
        $this->assertSame(2, $createdList->contacts()->count());
        $this->assertDatabaseHas('contacts', [
            'company_id' => $company->id,
            'email' => 'same@example.com',
        ]);
    }

    public function test_same_email_can_exist_in_different_companies_but_merges_inside_one_company(): void
    {
        $this->seed();

        [$account] = $this->seededAccountAndCompany();
        $firstCompany = Company::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'name' => 'Duplicate Company One',
        ]);
        $company = Company::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'name' => 'Duplicate Company Two',
        ]);

        $accountUpload = UploadedFile::fake()->createWithContent('account-contacts.csv', implode("\n", [
            'Name,Email,Category',
            'Account Same,same-company@example.com,Account',
        ]));
        $companyUpload = UploadedFile::fake()->createWithContent('company-contacts.csv', implode("\n", [
            'Name,Email,Category',
            'Company Same,same-company@example.com,Company',
            'Company Same Updated,SAME-COMPANY@example.com,Updated',
        ]));

        app(ImportService::class)->importContacts($firstCompany, $accountUpload, 'Account Contacts');
        app(ImportService::class)->importContacts($company, $companyUpload, 'Company Contacts');

        $this->assertSame(1, EmailContact::query()
            ->where('company_id', $firstCompany->id)
            ->where('email', 'same-company@example.com')
            ->count());
        $this->assertSame(1, EmailContact::query()
            ->where('company_id', $company->id)
            ->where('email', 'same-company@example.com')
            ->count());

        $companyContact = EmailContact::query()
            ->where('company_id', $company->id)
            ->where('email', 'same-company@example.com')
            ->firstOrFail();

        $this->assertSame('Company Same / Company Same Updated', $companyContact->name);
        $this->assertSame('Company / Updated', data_get($companyContact->extra_data, 'category'));
    }

    public function test_contact_manager_select_all_filtered_selects_all_filtered_contacts_across_pages(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();

        foreach (range(1, 20) as $index) {
            EmailContact::query()->firstOrCreate([
                'company_id' => $client->id,
                'email' => "bulk-select-{$index}@example.com",
            ], [
                'name' => "Bulk Select {$index}",
                'extra_data' => [],
            ]);
        }

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        $component = Livewire::test(EmailContactManager::class);
        $expectedCount = EmailContact::query()->where('company_id', $client->id)->count();

        $this->assertGreaterThan(15, $expectedCount);

        $component->call('toggleFilteredSelection');

        $this->assertCount($expectedCount, $component->get('selectedContactIds'));
    }

    public function test_removing_contact_from_list_keeps_master_contact_record(): void
    {
        $this->seed();

        [, $client] = $this->seededAccountAndCompany();
        $list = $client->emailLists()->firstOrFail();
        $contact = $list->contacts()->firstOrFail();

        app(ImportService::class)->removeContactFromList($list, $contact);

        $this->assertDatabaseHas('contacts', ['id' => $contact->id]);
        $this->assertFalse($list->fresh()->contacts()->whereKey($contact->id)->exists());
    }

    public function test_client_can_remove_contact_from_list_detail_route_without_deleting_master_contact(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $list = $client->emailLists()->firstOrFail();
        $contact = $list->contacts()->firstOrFail();
        $workspaceUrl = route('client.lists.workspace', ['list' => $list->id, 'mode' => 'view']);

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->from($workspaceUrl)
            ->delete(route('client.lists.members.destroy', ['list' => $list->id, 'contact' => $contact->id]))
            ->assertRedirect($workspaceUrl)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('contacts', ['id' => $contact->id]);
        $this->assertFalse($list->fresh()->contacts()->whereKey($contact->id)->exists());
    }

    public function test_list_workspace_same_row_remove_button_detaches_contact_without_deleting_master_contact(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $list = $client->emailLists()->firstOrFail();
        $contact = $list->contacts()->firstOrFail();

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        Livewire::test(EmailListWorkspace::class, ['list' => $list->id, 'mode' => 'edit'])
            ->call('removeContactFromList', $contact->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('contacts', ['id' => $contact->id]);
        $this->assertFalse($list->fresh()->contacts()->whereKey($contact->id)->exists());
    }

    public function test_contact_sheet_autosaves_new_rows_and_keeps_a_trailing_blank_row(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        $component = Livewire::test(EmailContactManager::class)
            ->call('openCreateModal')
            ->set('contactSheetRows.row_1.name', 'Sheet Person')
            ->set('contactSheetRows.row_1.email', 'sheet-person@example.com')
            ->set('contactSheetRows.row_1.category', 'VIP');

        $this->assertDatabaseHas('contacts', [
            'company_id' => $client->id,
            'email' => 'sheet-person@example.com',
        ]);

        $stored = EmailContact::query()
            ->where('company_id', $client->id)
            ->where('email', 'sheet-person@example.com')
            ->firstOrFail();

        $this->assertSame('Sheet Person', $stored->name);
        $this->assertSame('VIP', data_get($stored->extra_data, 'category'));

        $rows = $component->get('contactSheetRows');
        $this->assertCount(2, $rows);
        $lastRow = array_values($rows)[1];
        $this->assertSame('', $lastRow['name']);
        $this->assertSame('', $lastRow['email']);
    }

    public function test_list_workspace_edit_mode_only_shows_existing_member_rows(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $list = $client->emailLists()->firstOrFail();
        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        $component = Livewire::test(EmailListWorkspace::class, ['list' => $list->id, 'mode' => 'edit']);

        $rows = $component->get('editingRows');
        $this->assertNotEmpty($rows);
        $this->assertTrue(collect($rows)->keys()->every(fn ($rowKey): bool => ctype_digit((string) $rowKey)));
        $this->assertSame($list->contacts()->count(), count($rows));
    }

    public function test_list_workspace_edit_rows_show_real_name_and_email_when_extra_data_has_blank_reserved_keys(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $list = $client->emailLists()->firstOrFail();
        $contact = $list->contacts()->firstOrFail();
        $contact->update([
            'name' => 'Visible List Person',
            'email' => 'visible-list-person@example.com',
            'extra_data' => [
                'name' => '',
                'email' => '',
                'category' => 'VIP',
            ],
        ]);
        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        $component = Livewire::test(EmailListWorkspace::class, ['list' => $list->id, 'mode' => 'edit']);

        $rows = $component->get('editingRows');
        $this->assertSame('Visible List Person', $rows[$contact->id]['name']);
        $this->assertSame('visible-list-person@example.com', $rows[$contact->id]['email']);
        $this->assertSame('VIP', $rows[$contact->id]['category']);
        $component
            ->assertSeeHtml('value="Visible List Person"')
            ->assertSeeHtml('value="visible-list-person@example.com"')
            ->assertSeeHtml('value="VIP"');
    }

    public function test_list_workspace_save_button_updates_existing_member_rows(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $list = $client->emailLists()->firstOrFail();
        $contact = $list->contacts()->firstOrFail();
        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        $this->post(route('client.lists.members.save', ['list' => $list->id]), [
            'save_contact_id' => $contact->id,
            'rows' => [
                $contact->id => [
                    'name' => 'Edited List Person',
                    'email' => 'edited-list-person@example.com',
                ],
            ],
        ])->assertRedirect(route('client.lists.workspace', ['list' => $list->id, 'mode' => 'edit']));

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'company_id' => $client->id,
            'name' => 'Edited List Person',
            'email' => 'edited-list-person@example.com',
        ]);
        $this->assertTrue($list->fresh()->contacts()->whereKey($contact->id)->exists());
    }

    public function test_list_workspace_edit_replaces_row_values_without_merging_old_data(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $list = $client->emailLists()->firstOrFail();
        $contact = $list->contacts()->firstOrFail();
        $contact->update([
            'name' => 'Old Name',
            'email' => 'old-list-row@example.com',
            'extra_data' => ['category' => 'Old Category'],
        ]);
        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        $this->post(route('client.lists.members.save', ['list' => $list->id]), [
            'save_contact_id' => $contact->id,
            'rows' => [
                $contact->id => [
                    'name' => 'New Name',
                    'email' => 'new-list-row@example.com',
                    'category' => 'New Category',
                ],
            ],
        ])->assertRedirect(route('client.lists.workspace', ['list' => $list->id, 'mode' => 'edit']));

        $contact->refresh();
        $this->assertSame('New Name', $contact->name);
        $this->assertSame('new-list-row@example.com', $contact->email);
        $this->assertSame('New Category', data_get($contact->extra_data, 'category'));
        $this->assertStringNotContainsString('Old Name', $contact->name);
        $this->assertTrue($list->fresh()->contacts()->whereKey($contact->id)->exists());
    }

    public function test_contacts_edit_save_button_updates_existing_contact_rows(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $contact = EmailContact::query()
            ->where('company_id', $client->id)
            ->whereNotNull('email')
            ->firstOrFail();
        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        Livewire::test(EmailContactManager::class)
            ->set('mode', 'edit')
            ->set("editingRows.{$contact->id}.name", 'Edited Contact Person')
            ->set("editingRows.{$contact->id}.email", 'edited-contact-person@example.com')
            ->call('saveExistingRow', $contact->id)
            ->assertHasNoErrors('editingRows');

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'company_id' => $client->id,
            'name' => 'Edited Contact Person',
            'email' => 'edited-contact-person@example.com',
        ]);
    }

    public function test_list_workspace_bulk_save_skips_invalid_existing_rows_and_saves_valid_rows(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $list = $client->emailLists()->firstOrFail();
        $contacts = $list->contacts()->take(2)->get();
        $validContact = $contacts->firstOrFail();
        $invalidContact = $contacts->skip(1)->firstOrFail();

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        $this->post(route('client.lists.members.save', ['list' => $list->id]), [
            'rows' => [
                $validContact->id => [
                    'name' => 'Bulk Saved Person',
                    'email' => 'bulk-saved-person@example.com',
                ],
                $invalidContact->id => [
                    'name' => 'Invalid Person',
                    'email' => 'invalid-email',
                ],
            ],
        ])->assertRedirect(route('client.lists.workspace', ['list' => $list->id, 'mode' => 'edit']));

        $this->assertDatabaseHas('contacts', [
            'id' => $validContact->id,
            'company_id' => $client->id,
            'name' => 'Bulk Saved Person',
            'email' => 'bulk-saved-person@example.com',
        ]);
    }

    public function test_create_contact_from_list_preselects_list_and_returns_to_list_workspace(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $list = $client->emailLists()->firstOrFail();
        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        $this->get(route('client.contacts.create', ['list' => $list->id]))
            ->assertOk()
            ->assertSeeText('Back to list')
            ->assertSee($list->name);

        $component = Livewire::test(EmailContactManager::class)
            ->set('showCreatePage', true)
            ->set('createReturnListId', $list->id)
            ->set('selectedListIds', [$list->id]);

        $component
            ->set('contactSheetRows.row_1.name', 'List Create Person')
            ->set('contactSheetRows.row_1.email', 'list-create-person@example.com')
            ->call('saveCreateContactRow');

        $stored = EmailContact::query()
            ->where('company_id', $client->id)
            ->where('email', 'list-create-person@example.com')
            ->firstOrFail();

        $this->assertTrue($list->fresh()->contacts()->whereKey($stored->id)->exists());
        $component->assertRedirect(route('client.lists.workspace', [
            'list' => $list->id,
            'mode' => 'edit',
            'highlight' => $stored->id,
        ]));
    }

    public function test_contact_sheet_can_export_excel(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        Livewire::test(EmailContactManager::class)
            ->call('openCreateModal')
            ->call('exportContactSheet')
            ->assertFileDownloaded('contacts-sheet.xlsx');
    }

    private function seededAccountAndCompany(): array
    {
        $account = Client::query()->where('email', 'email@client.com')->firstOrFail();
        $company = Company::query()->where('client_id', $account->id)->firstOrFail();

        return [$account, $company];
    }
}
