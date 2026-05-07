<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailLog;
use App\Jobs\ProcessCampaignBatch;
use App\Services\EmailService;
use App\Services\CampaignService;
use App\Models\Company;
use App\Models\MailSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CampaignBatchThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_campaign_sends_only_100_recipients_per_minute_batch(): void
    {
        Mail::fake();
        Queue::fake();
        Carbon::setTestNow('2026-04-18 10:00:00');

        $account = Client::factory()->create(['plan_id' => null]);
        $client = Company::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'is_approved' => true,
        ]);

        MailSetting::query()->create([
            'client_id' => $client->id,
            'driver' => 'log',
            'from_address' => 'campaigns@example.com',
            'from_name' => 'Campaigns',
            'config' => ['channel' => 'stack'],
        ]);

        $client->brandFromEmails()->create([
            'local_part' => 'campaigns',
            'from_address' => 'campaigns@example.com',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $template = $client->emailTemplates()->create([
            'title' => 'Throttle Template',
            'subject' => 'Subject',
            'body' => '<p>Body</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 500,
        ]);

        $list = $client->emailLists()->create([
            'name' => 'Throttle List',
        ]);

        $contactIds = [];

        for ($index = 1; $index <= 150; $index++) {
            $contact = EmailContact::query()->create([
                'company_id' => $client->id,
                'name' => 'Recipient '.$index,
                'email' => sprintf('recipient-%03d@example.com', $index),
                'extra_data' => [],
            ]);

            $contactIds[] = $contact->id;
        }

        $list->contacts()->sync($contactIds);

        $campaign = $client->emailCampaigns()->create([
            'name' => 'Throttle Campaign',
            'from_address' => 'campaigns@example.com',
            'template_id' => $template->id,
            'list_id' => $list->id,
            'status' => EmailCampaign::STATUS_DRAFT,
            'total' => 0,
            'sent' => 0,
            'failed_count' => 0,
            'invalid_count' => 0,
            'batch_size' => 500,
        ]);

        $service = app(CampaignService::class);

        $campaign = $service->queueCampaign($campaign);
        $campaign->refresh();

        $this->assertSame(150, $campaign->total);
        $this->assertSame(0, $campaign->sent);
        $this->assertSame(EmailCampaign::STATUS_QUEUED, $campaign->status);
        Queue::assertPushed(ProcessCampaignBatch::class);

        $campaign = $service->processEmails($campaign->refresh());
        $campaign->refresh();

        $this->assertSame(100, $campaign->sent);
        $this->assertSame(EmailCampaign::STATUS_PROCESSING, $campaign->status);

        $campaign = $service->processEmails($campaign->refresh());
        $campaign->refresh();

        $this->assertSame(100, $campaign->sent);
        $this->assertSame(50, $campaign->recipients()->where('status', 'pending')->count());

        Carbon::setTestNow(now()->addSeconds(61));

        $campaign = $service->processEmails($campaign->refresh());
        $campaign->refresh();

        $this->assertSame(150, $campaign->sent);
        $this->assertSame(EmailCampaign::STATUS_COMPLETED, $campaign->status);

        Carbon::setTestNow();
    }

    public function test_invalid_recipient_address_is_bounced_and_campaign_continues(): void
    {
        Queue::fake();

        $account = Client::factory()->create(['plan_id' => null]);
        $client = Company::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'is_approved' => true,
        ]);

        MailSetting::query()->create([
            'client_id' => $client->id,
            'driver' => 'log',
            'from_address' => 'campaigns@example.com',
            'from_name' => 'Campaigns',
            'config' => ['channel' => 'stack'],
        ]);

        $client->brandFromEmails()->create([
            'local_part' => 'campaigns',
            'from_address' => 'campaigns@example.com',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $template = $client->emailTemplates()->create([
            'title' => 'Bounce Template',
            'subject' => 'Subject',
            'body' => '<p>Body</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 10,
        ]);

        $list = $client->emailLists()->create(['name' => 'Bounce List']);

        $contacts = collect([
            ['name' => 'Bad', 'email' => 'bad 498@gmail.com'],
            ['name' => 'Good One', 'email' => 'good-one@example.com'],
            ['name' => 'Good Two', 'email' => 'good-two@example.com'],
        ])->map(fn (array $data) => EmailContact::query()->create([
            'company_id' => $client->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'extra_data' => [],
        ]));

        $list->contacts()->sync($contacts->pluck('id')->all());

        $campaign = $client->emailCampaigns()->create([
            'name' => 'Bounce Continue Campaign',
            'from_address' => 'campaigns@example.com',
            'template_id' => $template->id,
            'list_id' => $list->id,
            'list_ids' => [$list->id],
            'status' => EmailCampaign::STATUS_DRAFT,
            'total' => 0,
            'sent' => 0,
            'failed_count' => 0,
            'invalid_count' => 0,
            'batch_size' => 10,
        ]);

        $this->mock(EmailService::class, function ($mock): void {
            $mock->shouldReceive('sendEmail')
                ->times(3)
                ->andReturn(
                    [
                        'ok' => false,
                        'message' => 'Email delivery failed.',
                        'data' => [
                            'status' => EmailLog::STATUS_FAILED,
                            'response' => 'Email "bad 498@gmail.com" does not comply with addr-spec of RFC 2822.',
                        ],
                    ],
                    [
                        'ok' => true,
                        'message' => 'Email sent successfully.',
                        'data' => [
                            'status' => EmailLog::STATUS_SENT,
                            'response' => 'Message accepted.',
                        ],
                    ],
                    [
                        'ok' => true,
                        'message' => 'Email sent successfully.',
                        'data' => [
                            'status' => EmailLog::STATUS_SENT,
                            'response' => 'Message accepted.',
                        ],
                    ],
                );
        });

        $service = app(CampaignService::class);
        $campaign = $service->queueCampaign($campaign, dispatch: false);
        $campaign = $service->processEmails($campaign->refresh(), respectCooldown: false, dispatchNext: false);

        $campaign->refresh();

        $this->assertSame(EmailCampaign::STATUS_COMPLETED, $campaign->status);
        $this->assertSame(2, $campaign->sent);
        $this->assertSame(0, $campaign->failed_count);
        $this->assertSame(1, $campaign->recipients()->where('status', EmailLog::STATUS_BOUNCED)->count());
        $this->assertSame(0, $campaign->recipients()->where('status', EmailLog::STATUS_PENDING)->count());
        $this->assertSame(3, $campaign->recipients()->count());
    }
}
