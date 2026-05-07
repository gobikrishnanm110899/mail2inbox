<?php

namespace App\Mail;

use App\Models\BrandFromEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EmailVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public BrandFromEmail $fromEmail,
    ) {
    }

    public function build(): static
    {
        $this->fromEmail->loadMissing('brand');
        $brandName = $this->fromEmail->brand?->name ?? 'Your Brand';
        $verificationUrl = route('email.verify', ['token' => $this->fromEmail->verification_token]);

        return $this
            ->subject('Verify your sender email - ' . $brandName)
            ->view('emails.email-verification', [
                'fromEmail' => $this->fromEmail,
                'brandName' => $brandName,
                'verificationUrl' => $verificationUrl,
            ]);
    }
}
