<?php

namespace App\Jobs;

use App\Services\BillingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

class SyncMonthlyInvoices implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;
    public int $timeout = 300;

    public function __construct()
    {
        $this->onQueue('billing');
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('billing:monthly-invoices'))
                ->expireAfter(900)
                ->dontRelease(),
        ];
    }

    public function handle(BillingService $billingService): void
    {
        $billingService->syncCurrentMonthlyInvoices();
    }
}
