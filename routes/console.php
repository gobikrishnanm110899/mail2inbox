<?php

use App\Jobs\SyncMonthlyInvoices;
use App\Services\BillingService;
use App\Models\AdminSmtpCredential;
use App\Models\EmailCampaign;
use App\Services\BounceDetectionService;
use App\Services\CampaignRuntimeService;
use App\Services\CampaignService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('billing:sync-monthly-invoices', function (BillingService $billingService): void {
    $count = $billingService->syncCurrentMonthlyInvoices();

    $this->info('Synced '.$count.' monthly invoice records.');
})->purpose('Sync current monthly postpaid invoices for all subscribed brands');

Artisan::command('billing:queue-monthly-invoices', function (): void {
    SyncMonthlyInvoices::dispatch();

    $this->info('Queued monthly invoice sync job.');
})->purpose('Queue current monthly postpaid invoice sync for all subscribed brands');

Artisan::command('campaigns:dispatch-scheduled', function (CampaignService $campaignService, CampaignRuntimeService $runtimeService): void {
    $campaigns = EmailCampaign::query()
        ->where('status', EmailCampaign::STATUS_SCHEDULED)
        ->whereNotNull('scheduled_at')
        ->where('scheduled_at', '<=', now())
        ->with(['client.mailSetting.activeSmtpCredential', 'client.account', 'client.brandFromEmails', 'template'])
        ->orderBy('scheduled_at')
        ->limit(20)
        ->get();

    $started = 0;
    $failed = 0;

    foreach ($campaigns as $campaign) {
        $client = $campaign->client;
        $senderAddress = strtolower(trim((string) $campaign->from_address));
        $approval = $client?->senderApprovalState($senderAddress) ?? ['ready' => false];
        $setting = $client?->mailSetting;
        $hasCredential = (filled($setting?->active_smtp_credential_id) && $setting?->activeSmtpCredential !== null)
            || AdminSmtpCredential::globalCredential() !== null;
        $hasSmtp = $client !== null
            && filled($senderAddress)
            && $hasCredential
            && (($setting?->driver ?? 'smtp') === 'smtp')
            && ($approval['ready'] ?? false);
        $audienceCount = $campaignService->audienceContactsCount($campaign);
        $availableCredits = (int) ($client?->account?->credits ?? 0);

        if (! $hasSmtp || $audienceCount === 0 || $audienceCount > $availableCredits) {
            $campaign->update([
                'status' => EmailCampaign::STATUS_FAILED,
                'total' => $audienceCount,
                'last_finished_at' => now(),
                'scheduled_at' => null,
                'scheduled_timezone' => null,
            ]);
            $failed++;

            continue;
        }

        $queuedCampaign = $campaignService->queueCampaign($campaign, dispatch: false);
        $runtimeService->activate($queuedCampaign);
        $started++;
    }

    $this->info('Started '.$started.' scheduled campaigns. Failed '.$failed.'.');
})->purpose('Start scheduled email campaigns whose schedule time has arrived');

Artisan::command('emails:check-bounces', function (BounceDetectionService $bounceDetectionService): void {
    $result = $bounceDetectionService->checkConfiguredMailboxes();

    $this->info(sprintf(
        'Checked %d recent mailbox message(s). Marked %d bounced recipient(s).',
        (int) ($result['checked'] ?? 0),
        (int) ($result['bounced'] ?? 0)
    ));

    foreach ($result['addresses'] as $address) {
        $this->line($address);
    }

    foreach ($result['errors'] as $error) {
        $this->warn($error);
    }
})->purpose('Check configured IMAP inboxes for bounced email notifications');

Schedule::command('billing:queue-monthly-invoices')->hourly();
Schedule::command('campaigns:dispatch-scheduled')->everyMinute();
Schedule::command('emails:check-bounces')->everyFiveMinutes();
