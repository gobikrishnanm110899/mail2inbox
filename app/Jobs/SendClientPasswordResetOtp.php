<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendClientPasswordResetOtp implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 30;

    public function __construct(
        public string $email,
        public string $clientName,
        public string $otp,
    ) {
        $this->onQueue('password-resets');
    }

    public function handle(): void
    {
        Mail::raw(
            "Hello {$this->clientName},\n\nYour Eamil password reset OTP is {$this->otp}.\n\nThis code expires in 10 minutes.",
            fn ($message) => $message
                ->to($this->email)
                ->subject('Your Eamil password reset OTP')
        );
    }
}
