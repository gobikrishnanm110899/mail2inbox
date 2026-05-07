<?php

namespace App\Services;

use App\Helpers\ResponseHelper;
use App\Models\Brand;
use App\Models\EmailTemplate;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailService
{
    public function __construct(
        protected MailSettingsService $mailSettingsService,
    ) {
    }

    public function sendEmail(Brand $client, string $recipient, string $subject, string $body, ?EmailTemplate $template = null, ?string $fromAddressOverride = null): array
    {
        try {
            $client->loadMissing('mailSetting');
            $this->mailSettingsService->applyForClient($client);

            Mail::send('emails.default', [
                'subject' => $subject,
                'body' => $body,
                'template' => $template,
                'client' => $client,
            ], function ($message) use ($recipient, $subject, $template, $client, $fromAddressOverride): void {
                $message->to($recipient)->subject($subject);

                $fromAddress = $fromAddressOverride ?: $template?->from_address ?: $client->mailSetting?->from_address ?: config('mail.from.address');
                $fromName = $template?->from_name ?: $client->mailSetting?->from_name ?: config('mail.from.name');

                if (filled($fromAddress)) {
                    $message->from($fromAddress, $fromName);
                }

                if (filled($template?->reply_to_address)) {
                    $message->replyTo($template->reply_to_address, $template->reply_to_name ?: $template->reply_to_address);
                }
            });

            return ResponseHelper::success('Email sent successfully.', [
                'status' => 'sent',
                'response' => 'Message accepted by the configured mail transport.',
            ]);
        } catch (Throwable $exception) {
            report($exception);
            $message = $this->friendlyDeliveryError($exception->getMessage());

            return ResponseHelper::error('Email delivery failed.', [
                'status' => 'failed',
                'response' => $message,
            ]);
        }
    }

    public function sendTestEmail(Brand $client, string $recipient, ?string $fromAddressOverride = null): array
    {
        return $this->sendEmail(
            $client,
            $recipient,
            'Eamil delivery test',
            '<p>Your Eamil delivery settings are active.</p><p>This test confirms the current mail configuration can deliver campaign traffic.</p>',
            null,
            $fromAddressOverride,
        );
    }

    protected function friendlyDeliveryError(string $message): string
    {
        if (str_contains(strtolower($message), '535 authentication failed')) {
            return 'ZeptoMail SMTP authentication failed. Check the saved brand SMTP token. '.Str::limit($message, 180, '');
        }

        return $message;
    }
}
