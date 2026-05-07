<?php

namespace App\Services;

use App\Models\EmailCampaign;
use App\Models\EmailLog;

class CampaignRuntimeService
{
    public function __construct(
        protected CampaignService $campaignService,
        protected QueueWorkerService $queueWorkerService,
    ) {
    }

    public function activate(EmailCampaign $campaign): array
    {
        $campaign = $campaign->fresh() ?? $campaign;
        $hadPending = $campaign->recipients()
            ->where('status', EmailLog::STATUS_PENDING)
            ->exists();

        if (! $hadPending) {
            if ($campaign->recipients()->exists() || $campaign->status !== EmailCampaign::STATUS_FAILED) {
                $this->campaignService->syncProgress($campaign);
            }

            return [
                'worker_running' => $this->queueWorkerService->isRunning(),
                'using_browser_fallback' => false,
                'had_pending' => false,
                'dispatched' => false,
            ];
        }

        $workerRunning = $this->usesAsyncQueue() && $this->queueWorkerService->ensureRunning();

        if ($workerRunning) {
            return [
                'worker_running' => true,
                'using_browser_fallback' => false,
                'had_pending' => true,
                'dispatched' => $this->campaignService->dispatchCampaign($campaign),
            ];
        }

        $campaign->update([
            'status' => EmailCampaign::STATUS_PROCESSING,
            'last_started_at' => $campaign->last_started_at ?? now(),
            'last_finished_at' => null,
        ]);

        $this->campaignService->syncProgress($campaign->fresh() ?? $campaign);

        return [
            'worker_running' => false,
            'using_browser_fallback' => true,
            'had_pending' => true,
            'dispatched' => false,
        ];
    }

    public function statusMessage(array $runtime, string $baseMessage = 'Send run updated.'): string
    {
        if (! $runtime['had_pending']) {
            return 'No pending recipients left to send.';
        }

        if ($runtime['worker_running'] && $runtime['dispatched']) {
            return $baseMessage.' Queue worker is running and the report will refresh while delivery continues.';
        }

        if ($runtime['using_browser_fallback']) {
            return $baseMessage.' Keep this report page open so the browser can continue sending the remaining recipients.';
        }

        return $baseMessage.' Pending recipients are ready and the report will keep refreshing.';
    }

    protected function usesAsyncQueue(): bool
    {
        if (app()->runningUnitTests()) {
            return true;
        }

        $connection = (string) config('queue.default');

        return (string) config("queue.connections.{$connection}.driver") !== 'sync';
    }
}
