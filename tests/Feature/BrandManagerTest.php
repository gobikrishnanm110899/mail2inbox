<?php

namespace Tests\Feature;

use App\Livewire\Client\BrandManager;
use App\Models\AdminSmtpCredential;
use App\Models\Brand;
use App\Models\BrandFromEmail;
use App\Models\Client;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailLog;
use App\Models\Import;
use App\Models\Invoice;
use App\Models\MailSetting;
use App\Models\UnsubscribeLog;
use App\Services\EmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class BrandManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_delete_inactive_brand_workspace(): void
    {
        $this->seed();

        $account = Client::factory()->create(['plan_id' => null]);
        $brand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'name' => 'Delete Me Brand',
        ]);
        $activeBrand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'name' => 'Keep Active Brand',
        ]);

        $list = $brand->emailLists()->create(['name' => 'Delete List']);
        $contact = EmailContact::query()->create([
            'company_id' => $brand->id,
            'name' => 'Delete Contact',
            'email' => 'delete-contact@example.test',
            'extra_data' => [],
        ]);
        $list->contacts()->attach($contact->id);

        $template = $brand->emailTemplates()->create([
            'title' => 'Delete Template',
            'subject' => 'Delete Subject',
            'body' => '<p>Delete body</p>',
        ]);

        $campaign = $brand->emailCampaigns()->create([
            'name' => 'Delete Campaign',
            'template_id' => $template->id,
            'list_id' => $list->id,
            'status' => EmailCampaign::STATUS_COMPLETED,
            'total' => 1,
            'sent' => 1,
            'failed_count' => 0,
            'invalid_count' => 0,
        ]);

        EmailLog::query()->create([
            'campaign_id' => $campaign->id,
            'email' => 'delete-recipient@example.test',
            'contact_name' => 'Delete Recipient',
            'status' => EmailLog::STATUS_SENT,
        ]);

        $import = Import::query()->create([
            'company_id' => $brand->id,
            'name' => 'Delete Import',
            'uploaded_file_name' => 'delete.csv',
            'stored_file_path' => null,
            'total_count' => 1,
            'valid_count' => 1,
            'invalid_count' => 0,
            'last_imported_at' => now(),
        ]);
        $import->rows()->create([
            'raw_data' => ['email' => 'delete-contact@example.test'],
            'is_processed' => true,
        ]);

        Invoice::query()->create([
            'client_id' => $brand->id,
            'invoice_number' => 'DELETE-INV-001',
            'amount' => 10,
            'status' => 'pending',
            'due_date' => now()->addDay(),
        ]);

        MailSetting::query()->create([
            'client_id' => $brand->id,
            'driver' => 'log',
            'from_address' => 'from@example.test',
            'from_name' => 'Sender',
            'config' => ['channel' => 'stack'],
        ]);

        AdminSmtpCredential::query()->create([
            'client_id' => $brand->id,
            'label' => 'Delete SMTP',
            'host' => 'smtp.example.test',
            'port' => 587,
            'username' => 'user',
            'password' => 'secret',
            'encryption' => 'tls',
            'from_address' => 'smtp-from@example.test',
            'from_name' => 'SMTP Sender',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        UnsubscribeLog::query()->create([
            'company_id' => $brand->id,
            'template_id' => $template->id,
            'email' => 'unsub@example.test',
            'removed_lists_count' => 1,
            'unsubscribed_at' => now(),
        ]);

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $activeBrand->id]);

        Livewire::test(BrandManager::class)
            ->call('deleteBrand', $brand->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);
        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
        $this->assertDatabaseMissing('lists', ['id' => $list->id]);
        $this->assertDatabaseMissing('email_templates', ['id' => $template->id]);
        $this->assertDatabaseMissing('email_campaigns', ['id' => $campaign->id]);
        $this->assertDatabaseMissing('email_logs', ['campaign_id' => $campaign->id]);
        $this->assertDatabaseMissing('imports', ['id' => $import->id]);
        $this->assertDatabaseMissing('import_rows', ['import_id' => $import->id]);
        $this->assertDatabaseMissing('invoices', ['client_id' => $brand->id]);
        $this->assertDatabaseMissing('mail_settings', ['client_id' => $brand->id]);
        $this->assertDatabaseMissing('admin_smtp_credentials', ['client_id' => $brand->id]);
        $this->assertDatabaseMissing('unsubscribe_logs', ['company_id' => $brand->id]);
        $this->assertDatabaseHas('clients', ['id' => $account->id]);
    }

    public function test_client_can_update_owned_brand_workspace(): void
    {
        Mail::fake();
        $this->seed();

        $account = Client::factory()->create(['plan_id' => null]);
        $brand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'name' => 'Original Brand',
            'email' => 'support@oldbrand.test',
        ]);
        BrandFromEmail::query()->create([
            'brand_id' => $brand->id,
            'local_part' => 'support',
            'from_address' => 'support@oldbrand.test',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        MailSetting::query()->create([
            'client_id' => $brand->id,
            'driver' => 'smtp',
            'from_address' => 'support@oldbrand.test',
            'domain_name' => 'oldbrand.test',
        ]);

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $brand->id]);

        Livewire::test(BrandManager::class, ['mode' => 'edit', 'brand' => $brand->id])
            ->assertSet('brand_name', 'Original Brand')
            ->set('brand_name', 'Updated Brand')
            ->set('domain_name', 'newbrand.test')
            ->set('from_email_names', ['support', 'sales'])
            ->call('updateBrand')
            ->assertHasNoErrors()
            ->assertRedirect(route('client.brands.show', ['brand' => $brand->id]));

        $this->assertDatabaseHas('brands', [
            'id' => $brand->id,
            'name' => 'Updated Brand',
            'email' => 'support@newbrand.test',
            'is_approved' => false,
        ]);
        $this->assertDatabaseHas('brand_from_emails', [
            'brand_id' => $brand->id,
            'from_address' => 'sales@newbrand.test',
        ]);
        $this->assertDatabaseHas('mail_settings', [
            'client_id' => $brand->id,
            'from_address' => 'support@newbrand.test',
            'domain_name' => 'newbrand.test',
        ]);
    }

    public function test_client_can_update_brand_to_duplicate_sender_email(): void
    {
        Mail::fake();
        $this->seed();

        $account = Client::factory()->create(['plan_id' => null]);
        $brand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'name' => 'Original Brand',
            'email' => 'hello@antzmedia.com',
        ]);
        $otherBrand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'name' => 'Other Brand',
            'email' => 'support@antzmedia.com',
        ]);
        BrandFromEmail::query()->create([
            'brand_id' => $otherBrand->id,
            'local_part' => 'support',
            'from_address' => 'support@antzmedia.com',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $brand->id]);

        Livewire::test(BrandManager::class, ['mode' => 'edit', 'brand' => $brand->id])
            ->set('brand_name', 'Original Brand')
            ->set('domain_name', '@antzmedia.com')
            ->set('from_email_names', ['support'])
            ->call('updateBrand')
            ->assertHasNoErrors()
            ->assertRedirect(route('client.brands.show', ['brand' => $brand->id]));

        $this->assertDatabaseHas('brands', [
            'id' => $brand->id,
            'email' => 'support@antzmedia.com',
        ]);
        $this->assertDatabaseHas('mail_settings', [
            'client_id' => $brand->id,
            'domain_name' => 'antzmedia.com',
        ]);
    }

    public function test_client_can_send_brand_test_email_from_details_modal(): void
    {
        $this->seed();

        $account = Client::factory()->create(['plan_id' => null, 'email' => 'account@example.test']);
        $brand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'email' => 'support@antzmedia.com',
        ]);
        $fromEmail = BrandFromEmail::query()->create([
            'brand_id' => $brand->id,
            'local_part' => 'support',
            'from_address' => 'support@antzmedia.com',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        $smtp = AdminSmtpCredential::query()->create([
            'client_id' => $brand->id,
            'label' => 'Brand SMTP',
            'host' => 'smtp.zeptomail.in',
            'port' => 587,
            'username' => 'emailapikey',
            'password' => 'secret-token',
            'encryption' => 'tls',
            'from_address' => 'support@antzmedia.com',
            'from_name' => 'Antz Media',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        MailSetting::query()->create([
            'client_id' => $brand->id,
            'driver' => 'smtp',
            'from_address' => 'support@antzmedia.com',
            'domain_name' => 'antzmedia.com',
            'active_smtp_credential_id' => $smtp->id,
        ]);

        $this->mock(EmailService::class, function ($mock) use ($brand): void {
            $mock->shouldReceive('sendTestEmail')
                ->once()
                ->withArgs(fn ($givenBrand, $recipient, $fromAddress): bool => $givenBrand->is($brand)
                    && $recipient === 'test@example.test'
                    && $fromAddress === 'edited@antzmedia.com')
                ->andReturn([
                    'ok' => true,
                    'message' => 'Email sent successfully.',
                    'data' => ['response' => 'Message accepted.'],
                ]);
        });

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $brand->id]);

        Livewire::test(BrandManager::class, ['mode' => 'show', 'brand' => $brand->id])
            ->call('openTestEmailModal', $fromEmail->id)
            ->assertSet('testEmailRecipient', 'support@antzmedia.com')
            ->assertSet('testFromAddress', 'support@antzmedia.com')
            ->set('testEmailRecipient', 'test@example.test')
            ->set('testFromAddress', 'edited@antzmedia.com')
            ->call('sendBrandTestEmail')
            ->assertHasNoErrors()
            ->assertSet('testEmailSent', true)
            ->assertSet('showTestEmailModal', false);
    }

    public function test_client_test_email_modal_closes_after_smtp_failure(): void
    {
        $this->seed();

        $account = Client::factory()->create(['plan_id' => null, 'email' => 'account@example.test']);
        $brand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'email' => 'support@antzmedia.com',
        ]);
        $fromEmail = BrandFromEmail::query()->create([
            'brand_id' => $brand->id,
            'local_part' => 'support',
            'from_address' => 'support@antzmedia.com',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        $smtp = AdminSmtpCredential::query()->create([
            'client_id' => $brand->id,
            'label' => 'Brand SMTP',
            'host' => 'smtp.zeptomail.in',
            'port' => 587,
            'username' => 'emailapikey',
            'password' => 'bad-token',
            'encryption' => 'tls',
            'from_address' => 'support@antzmedia.com',
            'from_name' => 'Antz Media',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        MailSetting::query()->create([
            'client_id' => $brand->id,
            'driver' => 'smtp',
            'from_address' => 'support@antzmedia.com',
            'domain_name' => 'antzmedia.com',
            'active_smtp_credential_id' => $smtp->id,
        ]);

        $this->mock(EmailService::class, function ($mock): void {
            $mock->shouldReceive('sendTestEmail')
                ->once()
                ->andReturn([
                    'ok' => false,
                    'message' => 'Email delivery failed.',
                    'data' => ['response' => 'ZeptoMail SMTP authentication failed.'],
                ]);
        });

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $brand->id]);

        Livewire::test(BrandManager::class, ['mode' => 'show', 'brand' => $brand->id])
            ->call('openTestEmailModal', $fromEmail->id)
            ->set('testEmailRecipient', 'test@example.test')
            ->call('sendBrandTestEmail')
            ->assertHasNoErrors()
            ->assertSet('testEmailSent', false)
            ->assertSet('showTestEmailModal', false);
    }

    public function test_client_cannot_delete_active_brand(): void
    {
        $this->seed();

        $account = Client::factory()->create(['plan_id' => null]);
        $brand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'name' => 'Active Brand',
        ]);

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $brand->id]);

        Livewire::test(BrandManager::class)
            ->call('deleteBrand', $brand->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('brands', ['id' => $brand->id]);
    }
}
