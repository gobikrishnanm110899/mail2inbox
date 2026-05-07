<?php

namespace Tests\Feature;

use App\Livewire\Client\CampaignManager;
use App\Jobs\ProcessCampaignBatch;
use App\Models\AdminSmtpCredential;
use App\Models\Client;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailLog;
use App\Models\MailSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class CampaignRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_is_redirected_to_the_campaign_page_modal_for_send_run_creation(): void
    {
        [$account, $client] = $this->createWorkspace();
        $this->configureApprovedSender($client);
        $client->emailTemplates()->create([
            'title' => 'Welcome Draft',
            'subject' => 'Hello {{name}}',
            'body' => '<p>Welcome</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 100,
        ]);
        $client->emailLists()->create([
            'name' => 'Main Audience',
        ]);

        $response = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->followingRedirects()
            ->get(route('client.campaigns.create'));

        $response->assertOk();
        $response->assertSee('Save draft');
        $response->assertSee('Template');
        $response->assertSee('Audience lists');
    }

    public function test_client_can_open_a_campaign_show_page_with_run_sections(): void
    {
        [$account, $client] = $this->createWorkspace();
        $this->configureApprovedSender($client);
        $template = $client->emailTemplates()->create([
            'title' => 'Follow Up',
            'subject' => 'Checking in',
            'body' => '<p>Body</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 100,
        ]);
        $list = $client->emailLists()->create([
            'name' => 'Prospects',
        ]);
        $campaign = $client->emailCampaigns()->create([
            'template_id' => $template->id,
            'list_id' => $list->id,
            'from_address' => 'campaigns@example.com',
            'status' => EmailCampaign::STATUS_COMPLETED,
            'total' => 0,
            'sent' => 0,
            'failed_count' => 0,
            'invalid_count' => 0,
            'batch_size' => 100,
        ]);

        $response = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->get(route('client.campaigns.show', ['campaign' => $campaign->id]));

        $response->assertOk();
        $response->assertSee('Last 15 + Next 15');
        $response->assertSee('Retry + Bounced');
        $response->assertSee('Recipient Details');
    }

    public function test_starting_a_send_run_from_campaign_manager_redirects_to_run_detail_page(): void
    {
        Queue::fake();

        [$account, $client] = $this->createWorkspace();
        $this->configureApprovedSender($client);

        $template = $client->emailTemplates()->create([
            'title' => 'Launch Draft',
            'subject' => 'Hello',
            'body' => '<p>Body</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 100,
        ]);

        $list = $client->emailLists()->create([
            'name' => 'Launch Audience',
        ]);

        $contact = EmailContact::query()->create([
            'company_id' => $client->id,
            'name' => 'Recipient One',
            'email' => 'recipient-one@example.com',
            'extra_data' => [],
        ]);

        $list->contacts()->sync([$contact->id]);

        $campaign = $client->emailCampaigns()->create([
            'name' => 'Launch Campaign',
            'template_id' => $template->id,
            'list_id' => $list->id,
            'list_ids' => [$list->id],
            'from_address' => 'campaigns@example.com',
            'status' => EmailCampaign::STATUS_DRAFT,
            'total' => 0,
            'sent' => 0,
            'failed_count' => 0,
            'invalid_count' => 0,
            'batch_size' => 100,
        ]);

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        $component = Livewire::test(CampaignManager::class)
            ->call('startDraftCampaign', $campaign->id);

        $campaign->refresh();

        $component->assertRedirect(route('client.campaigns.show', ['campaign' => $campaign->id]));
        $this->assertSame(EmailCampaign::STATUS_QUEUED, $campaign->status);
        Queue::assertPushed(ProcessCampaignBatch::class);
    }

    public function test_processing_campaign_show_page_displays_stop_action(): void
    {
        [$account, $client] = $this->createWorkspace();
        $this->configureApprovedSender($client);
        $template = $client->emailTemplates()->create([
            'title' => 'Processing Draft',
            'subject' => 'Checking in',
            'body' => '<p>Body</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 100,
        ]);
        $list = $client->emailLists()->create([
            'name' => 'Processing Audience',
        ]);
        $campaign = $client->emailCampaigns()->create([
            'template_id' => $template->id,
            'list_id' => $list->id,
            'from_address' => 'campaigns@example.com',
            'status' => EmailCampaign::STATUS_PROCESSING,
            'total' => 10,
            'sent' => 2,
            'failed_count' => 0,
            'invalid_count' => 0,
            'batch_size' => 100,
        ]);

        $response = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->get(route('client.campaigns.show', ['campaign' => $campaign->id]));

        $response->assertOk();
        $response->assertSee('Stop');
    }

    public function test_paused_campaign_show_page_displays_resume_action(): void
    {
        [$account, $client] = $this->createWorkspace();
        $this->configureApprovedSender($client);
        $template = $client->emailTemplates()->create([
            'title' => 'Paused Draft',
            'subject' => 'Checking in',
            'body' => '<p>Body</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 100,
        ]);
        $list = $client->emailLists()->create([
            'name' => 'Paused Audience',
        ]);
        $campaign = $client->emailCampaigns()->create([
            'template_id' => $template->id,
            'list_id' => $list->id,
            'from_address' => 'campaigns@example.com',
            'status' => EmailCampaign::STATUS_PAUSED,
            'total' => 10,
            'sent' => 2,
            'failed_count' => 1,
            'invalid_count' => 0,
            'batch_size' => 100,
        ]);

        $response = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->get(route('client.campaigns.show', ['campaign' => $campaign->id]));

        $response->assertOk();
        $response->assertSee('Resume');
    }

    public function test_campaign_manager_shows_bounced_count_separately_and_links_to_bounced_list(): void
    {
        [$account, $client] = $this->createWorkspace();
        $this->configureApprovedSender($client);
        $template = $client->emailTemplates()->create([
            'title' => 'Bounce Draft',
            'subject' => 'Checking in',
            'body' => '<p>Body</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 100,
        ]);
        $list = $client->emailLists()->create([
            'name' => 'Bounce Audience',
        ]);
        $campaign = $client->emailCampaigns()->create([
            'name' => 'Bounce Campaign',
            'template_id' => $template->id,
            'list_id' => $list->id,
            'from_address' => 'campaigns@example.com',
            'status' => EmailCampaign::STATUS_COMPLETED_WITH_ERRORS,
            'total' => 3,
            'sent' => 1,
            'failed_count' => 2,
            'invalid_count' => 0,
            'batch_size' => 100,
        ]);

        EmailLog::query()->create([
            'campaign_id' => $campaign->id,
            'email' => 'sent@example.com',
            'status' => EmailLog::STATUS_SENT,
        ]);
        EmailLog::query()->create([
            'campaign_id' => $campaign->id,
            'email' => 'failed@example.com',
            'status' => EmailLog::STATUS_FAILED,
        ]);
        EmailLog::query()->create([
            'campaign_id' => $campaign->id,
            'email' => 'bounced@example.com',
            'status' => EmailLog::STATUS_BOUNCED,
            'bounce_type' => 'hard',
            'bounce_reason' => 'Invalid recipient',
            'bounce_detected_at' => now(),
        ]);

        $response = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->get(route('client.campaigns'));

        $response->assertOk();
        $response->assertSeeText('Bounce Campaign');
        $response->assertSeeText('bounced');
        $response->assertSee('section=recipients', false);
        $response->assertSee('view=bounced', false);
    }

    public function test_client_bounced_emails_page_lists_campaigns_then_campaign_details(): void
    {
        [$account, $client] = $this->createWorkspace();
        $this->configureApprovedSender($client);
        $template = $client->emailTemplates()->create([
            'title' => 'Bounce Detail Draft',
            'subject' => 'Checking in',
            'body' => '<p>Body</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 100,
        ]);
        $list = $client->emailLists()->create([
            'name' => 'Bounce Detail Audience',
        ]);
        $campaign = $client->emailCampaigns()->create([
            'name' => 'Bounce Detail Campaign',
            'template_id' => $template->id,
            'list_id' => $list->id,
            'from_address' => 'campaigns@example.com',
            'status' => EmailCampaign::STATUS_COMPLETED_WITH_ERRORS,
            'total' => 1,
            'sent' => 0,
            'failed_count' => 1,
            'invalid_count' => 0,
            'batch_size' => 100,
        ]);

        EmailLog::query()->create([
            'campaign_id' => $campaign->id,
            'email' => 'bounced-detail@example.com',
            'status' => EmailLog::STATUS_BOUNCED,
            'bounce_type' => 'hard',
            'bounce_reason' => 'Invalid recipient',
            'final_recipient' => 'bounced-detail@example.com',
            'bounce_detected_at' => now(),
        ]);

        $response = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->get(route('client.bounced-emails'));

        $response->assertOk();
        $response->assertSeeText('Campaigns With Bounced Emails');
        $response->assertSeeText('Bounce Detail Campaign');
        $response->assertSeeText('Bounce Detail Audience');
        $response->assertSeeText('campaigns@example.com');
        $response->assertSeeText('bounced');
        $response->assertSee(route('client.bounced-emails', ['campaign' => $campaign->id]), false);

        $detailResponse = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->get(route('client.bounced-emails', ['campaign' => $campaign->id]));

        $detailResponse->assertOk();
        $detailResponse->assertSeeText('Bounced Email Details');
        $detailResponse->assertSeeText('bounced-detail@example.com');
        $detailResponse->assertSeeText('Bounce Detail Campaign');
        $detailResponse->assertSeeText('Invalid recipient');
    }

    private function createWorkspace(): array
    {
        $account = Client::factory()->create(['plan_id' => null]);
        $company = Company::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'is_approved' => true,
        ]);

        return [$account, $company];
    }

    private function configureApprovedSender(Company $client): void
    {
        $smtp = AdminSmtpCredential::query()->create([
            'client_id' => $client->id,
            'label' => 'Test SMTP',
            'host' => 'smtp.example.com',
            'port' => 587,
            'username' => 'campaigns@example.com',
            'password' => 'secret',
            'encryption' => 'tls',
            'from_address' => 'campaigns@example.com',
            'from_name' => 'Campaigns',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        MailSetting::query()->create([
            'client_id' => $client->id,
            'driver' => 'smtp',
            'from_address' => 'campaigns@example.com',
            'from_name' => 'Campaigns',
            'domain_name' => 'example.com',
            'active_smtp_credential_id' => $smtp->id,
            'config' => ['channel' => 'stack'],
        ]);

        $client->brandFromEmails()->create([
            'local_part' => 'campaigns',
            'from_address' => 'campaigns@example.com',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
    }
}
