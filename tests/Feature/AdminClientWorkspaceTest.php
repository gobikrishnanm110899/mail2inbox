<?php

namespace Tests\Feature;

use App\Livewire\Admin\ClientWorkspace;
use App\Models\AdminSmtpCredential;
use App\Models\Brand;
use App\Models\BrandFromEmail;
use App\Models\Client;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Models\MailSetting;
use App\Services\EmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminClientWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_send_smtp_test_from_each_brand_sender_email(): void
    {
        $this->seed();

        $account = Client::factory()->create(['email' => 'account@example.test', 'plan_id' => null]);
        $brand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'email' => 'support@antzmedia.com',
        ]);
        $support = BrandFromEmail::query()->create([
            'brand_id' => $brand->id,
            'local_part' => 'support',
            'from_address' => 'support@antzmedia.com',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
        BrandFromEmail::query()->create([
            'brand_id' => $brand->id,
            'local_part' => 'sales',
            'from_address' => 'sales@antzmedia.com',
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
                    && $recipient === 'recipient@example.test'
                    && $fromAddress === 'edited@antzmedia.com')
                ->andReturn([
                    'ok' => true,
                    'message' => 'Email sent successfully.',
                    'data' => ['response' => 'Message accepted.'],
                ]);
        });

        Livewire::test(ClientWorkspace::class, ['clientId' => $account->id])
            ->call('openBrandSmtpTestModal', $support->id)
            ->assertSet('showSmtpTestModal', true)
            ->assertSet('smtpTestFromAddress', 'support@antzmedia.com')
            ->assertSet('smtpTestEmail', 'support@antzmedia.com')
            ->set('smtpTestEmail', 'recipient@example.test')
            ->set('smtpTestFromAddress', 'edited@antzmedia.com')
            ->call('sendBrandSmtpTestEmail')
            ->assertHasNoErrors()
            ->assertSet('smtpTestEmailSent', true)
            ->assertSet('showSmtpTestModal', false);
    }

    public function test_admin_smtp_test_modal_closes_after_smtp_failure(): void
    {
        $this->seed();

        $account = Client::factory()->create(['email' => 'account@example.test', 'plan_id' => null]);
        $brand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'email' => 'support@antzmedia.com',
        ]);
        $support = BrandFromEmail::query()->create([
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

        Livewire::test(ClientWorkspace::class, ['clientId' => $account->id])
            ->call('openBrandSmtpTestModal', $support->id)
            ->set('smtpTestEmail', 'recipient@example.test')
            ->call('sendBrandSmtpTestEmail')
            ->assertHasNoErrors()
            ->assertSet('smtpTestEmailSent', false)
            ->assertSet('showSmtpTestModal', false);
    }

    public function test_admin_brand_smtp_save_disables_imap_because_zeptomail_uses_webhooks(): void
    {
        $this->seed();

        $account = Client::factory()->create(['email' => 'account@example.test', 'plan_id' => null]);
        $brand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'email' => 'support@example.test',
        ]);
        BrandFromEmail::query()->create([
            'brand_id' => $brand->id,
            'local_part' => 'support',
            'from_address' => 'support@example.test',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        Livewire::test(ClientWorkspace::class, ['clientId' => $account->id])
            ->set('smtpHost', 'smtp.gmail.com')
            ->set('smtpPort', '587')
            ->set('smtpUsername', 'support@example.test')
            ->set('smtpPassword', 'real-app-password')
            ->set('smtpEncryption', 'tls')
            ->set('smtpFromAddress', 'support@example.test')
            ->set('smtpFromName', 'Support')
            ->call('saveBrandSmtpCredential')
            ->assertHasNoErrors();

        $credential = AdminSmtpCredential::query()->where('client_id', $brand->id)->firstOrFail();

        $this->assertSame('smtp.gmail.com', $credential->host);
        $this->assertSame('support@example.test', $credential->username);
        $this->assertSame('real-app-password', $credential->password);
        $this->assertNull($credential->imap_host);
        $this->assertNull($credential->imap_port);
        $this->assertNull($credential->imap_encryption);
        $this->assertNull($credential->imap_username);
        $this->assertNull($credential->imap_password);
        $this->assertFalse((bool) $credential->imap_enabled);
    }

    public function test_zeptomail_webhook_marks_matching_recipient_as_bounced(): void
    {
        $this->seed();

        $account = Client::factory()->create(['email' => 'account@example.test', 'plan_id' => null]);
        $brand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'email' => 'support@example.test',
        ]);
        $campaign = EmailCampaign::query()->create([
            'client_id' => $brand->id,
            'name' => 'Webhook Test',
            'from_address' => 'support@example.test',
            'status' => EmailCampaign::STATUS_COMPLETED,
            'total' => 1,
            'sent' => 1,
            'failed_count' => 0,
        ]);
        $log = EmailLog::query()->create([
            'campaign_id' => $campaign->id,
            'email' => 'wrong@example.test',
            'status' => EmailLog::STATUS_SENT,
            'response' => 'Message accepted.',
            'sent_at' => now(),
        ]);

        $this->postJson(route('webhooks.zeptomail'), [
            'event_name' => 'hard bounce',
            'email_info' => [
                'from' => ['address' => 'support@example.test'],
                'to' => [
                    ['address' => 'wrong@example.test'],
                ],
            ],
            'event_data' => [
                'details' => [
                    'reason' => 'Invalid recipient',
                    'diagnostic_message' => '550 User unknown',
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('matched', true);

        $log->refresh();
        $this->assertSame(EmailLog::STATUS_BOUNCED, $log->status);
        $this->assertSame('hard', $log->bounce_type);
        $this->assertSame('Invalid recipient', $log->bounce_reason);
        $this->assertSame('550 User unknown', $log->diagnostic_code);
        $this->assertSame('wrong@example.test', $log->final_recipient);
    }

    public function test_admin_can_create_brand_from_workspace_modal(): void
    {
        $this->seed();

        $account = Client::factory()->create(['email' => 'account@example.test', 'plan_id' => null]);

        Livewire::test(ClientWorkspace::class, ['clientId' => $account->id])
            ->call('openCreateWorkspaceBrandModal')
            ->assertSet('showWorkspaceBrandModal', true)
            ->set('workspaceBrandName', 'Company 02')
            ->set('workspaceBrandDomain', '@antzmedia.com')
            ->set('workspaceBrandFromEmailNames', ['support', 'sales@antzmedia.com'])
            ->call('saveWorkspaceBrand')
            ->assertHasNoErrors()
            ->assertSet('showWorkspaceBrandModal', false);

        $brand = Brand::query()
            ->where('client_id', $account->id)
            ->where('name', 'Company 02')
            ->firstOrFail();

        $this->assertSame('support@antzmedia.com', $brand->email);
        $this->assertDatabaseHas('brand_from_emails', [
            'brand_id' => $brand->id,
            'from_address' => 'sales@antzmedia.com',
            'is_approved' => true,
        ]);
        $this->assertDatabaseHas('mail_settings', [
            'client_id' => $brand->id,
            'from_address' => 'support@antzmedia.com',
            'domain_name' => 'antzmedia.com',
        ]);
    }

    public function test_admin_can_edit_brand_from_workspace_modal(): void
    {
        $this->seed();

        $account = Client::factory()->create(['email' => 'account@example.test', 'plan_id' => null]);
        $brand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'name' => 'Company 01',
            'email' => 'support@old.test',
        ]);
        BrandFromEmail::query()->create([
            'brand_id' => $brand->id,
            'local_part' => 'support',
            'from_address' => 'support@old.test',
            'is_approved' => true,
        ]);
        MailSetting::query()->create([
            'client_id' => $brand->id,
            'driver' => 'smtp',
            'from_address' => 'support@old.test',
            'domain_name' => 'old.test',
        ]);

        Livewire::test(ClientWorkspace::class, ['clientId' => $account->id])
            ->call('openEditWorkspaceBrandModal', $brand->id)
            ->assertSet('showWorkspaceBrandModal', true)
            ->assertSet('workspaceBrandName', 'Company 01')
            ->set('workspaceBrandName', 'Company 01 Updated')
            ->set('workspaceBrandDomain', 'antzmedia.com')
            ->set('workspaceBrandFromEmailNames', ['hello', 'support'])
            ->call('saveWorkspaceBrand')
            ->assertHasNoErrors()
            ->assertSet('showWorkspaceBrandModal', false);

        $this->assertDatabaseHas('brands', [
            'id' => $brand->id,
            'name' => 'Company 01 Updated',
            'email' => 'hello@antzmedia.com',
        ]);
        $this->assertDatabaseHas('brand_from_emails', [
            'brand_id' => $brand->id,
            'from_address' => 'support@antzmedia.com',
        ]);
        $this->assertDatabaseMissing('brand_from_emails', [
            'brand_id' => $brand->id,
            'from_address' => 'support@old.test',
        ]);
    }
}
