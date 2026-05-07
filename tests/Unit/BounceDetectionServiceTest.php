<?php

namespace Tests\Unit;

use App\Services\BounceDetectionService;
use PHPUnit\Framework\TestCase;

class BounceDetectionServiceTest extends TestCase
{
    public function test_bounce_subject_filter_accepts_delivery_failure_subjects(): void
    {
        $service = new BounceDetectionService();

        $this->assertTrue($service->isBounceSubject('Delivery Failed: returned mail'));
        $this->assertTrue($service->isBounceSubject('Undelivered Mail Returned to Sender'));
        $this->assertTrue($service->isBounceSubject('Mail Delivery Subsystem'));
        $this->assertTrue($service->isBounceSubject('Message not delivered'));
        $this->assertFalse($service->isBounceSubject('Normal customer reply'));
    }

    public function test_extracts_only_bounced_email_address_from_body(): void
    {
        $service = new BounceDetectionService();

        $body = "Delivery Status Notification\nFinal-Recipient: rfc822; bad-user@example.test\nDiagnostic-Code: smtp; 550 User unknown";

        $this->assertSame('bad-user@example.test', $service->extractRecipient($body));
    }

    public function test_extracts_x_failed_recipients_header(): void
    {
        $service = new BounceDetectionService();

        $body = "X-Failed-Recipients: invalid@example.test\nSubject: Mail Delivery Subsystem\n550 mailbox not found";

        $this->assertSame('invalid@example.test', $service->extractRecipient($body));
    }
}
