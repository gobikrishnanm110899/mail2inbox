<?php

namespace App\Jobs;

use App\Models\EmailCampaign;
use App\Services\CampaignService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessCampaignBatch implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public bool $deleteWhenMissingModels = true;
    public int $tries = 3;
    public int $timeout = 180;

    public function __construct(
        public int $campaignId,
    ) {
        $this->onQueue(CampaignService::QUEUE_NAME);
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('campaign:'.$this->campaignId))
                ->expireAfter(600)
                ->dontRelease(),
        ];
    }

    public function backoff(): int
    {
        return 15;
    }

    public function handle(CampaignService $campaignService): void
    {
        $campaign = EmailCampaign::query()->find($this->campaignId);

        if (! $campaign) {
            return;
        }

        $campaignService->processEmails($campaign);
    }

    public function failed(Throwable $exception): void
    {
        $campaign = EmailCampaign::query()->find($this->campaignId);

        if ($campaign && in_array($campaign->status, [EmailCampaign::STATUS_QUEUED, EmailCampaign::STATUS_PROCESSING], true)) {
            $campaign->update([
                'status' => EmailCampaign::STATUS_PAUSED,
                'last_finished_at' => now(),
            ]);
        }

        Log::error('Campaign batch job failed.', [
            'campaign_id' => $this->campaignId,
            'message' => $exception->getMessage(),
        ]);
    }
}
