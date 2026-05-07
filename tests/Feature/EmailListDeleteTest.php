<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailListDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_delete_a_list_without_deleting_master_contacts(): void
    {
        [$account, $client] = $this->createWorkspace();
        $list = EmailList::query()->create([
            'company_id' => $client->id,
            'name' => 'Delete Me',
        ]);
        $contact = EmailContact::query()->create([
            'company_id' => $client->id,
            'name' => 'List Contact',
            'email' => 'list-contact@example.com',
            'extra_data' => [],
        ]);
        $list->contacts()->attach($contact->id);

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->delete(route('client.lists.destroy', ['list' => $list->id]))
            ->assertRedirect(route('client.lists'));

        $this->assertDatabaseMissing('lists', ['id' => $list->id]);
        $this->assertDatabaseHas('contacts', ['id' => $contact->id]);
        $this->assertDatabaseMissing('contact_list', [
            'list_id' => $list->id,
            'contact_id' => $contact->id,
        ]);
    }

    public function test_deleting_a_list_keeps_campaign_history_and_clears_the_list_reference(): void
    {
        [$account, $client] = $this->createWorkspace();
        $list = EmailList::query()->create([
            'company_id' => $client->id,
            'name' => 'Campaign List',
        ]);
        $template = $client->emailTemplates()->create([
            'title' => 'Deletion Template',
            'subject' => 'Subject',
            'body' => '<p>Body</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 100,
        ]);
        $campaign = EmailCampaign::query()->create([
            'client_id' => $client->id,
            'template_id' => $template->id,
            'list_id' => $list->id,
            'status' => EmailCampaign::STATUS_COMPLETED,
            'total' => 10,
            'sent' => 10,
            'failed_count' => 0,
            'invalid_count' => 0,
            'batch_size' => 100,
        ]);

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->delete(route('client.lists.destroy', ['list' => $list->id]))
            ->assertRedirect(route('client.lists'));

        $this->assertDatabaseMissing('lists', ['id' => $list->id]);
        $this->assertDatabaseHas('email_campaigns', [
            'id' => $campaign->id,
            'list_id' => null,
        ]);
    }

    private function createWorkspace(): array
    {
        $account = Client::factory()->create(['plan_id' => null]);
        $company = Company::factory()->create(['client_id' => $account->id, 'plan_id' => $account->plan_id, 'credits' => $account->credits]);

        return [$account, $company];
    }
}
