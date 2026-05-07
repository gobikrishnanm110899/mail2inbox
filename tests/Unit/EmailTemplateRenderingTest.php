<?php

namespace Tests\Unit;

use App\Models\EmailTemplate;
use PHPUnit\Framework\TestCase;

class EmailTemplateRenderingTest extends TestCase
{
    public function test_template_tokens_are_rendered_for_subject_and_body(): void
    {
        $template = new EmailTemplate([
            'subject' => 'Hello {{name}}',
            'body' => '<p>{{name}}</p><p>{{email}}</p>',
        ]);

        $this->assertSame('Hello Jane Doe', $template->renderSubjectFor('Jane Doe', 'jane@example.com'));
        $this->assertSame('<p>Jane Doe</p><p>jane@example.com</p>', $template->renderBodyFor('Jane Doe', 'jane@example.com'));
    }

    public function test_template_rendering_falls_back_when_name_is_missing(): void
    {
        $template = new EmailTemplate([
            'subject' => 'Hello {{name}}',
            'body' => '<p>{{name}}</p>',
        ]);

        $this->assertSame('Hello Subscriber', $template->renderSubjectFor('', 'subscriber@example.com'));
        $this->assertSame('<p>Subscriber</p>', $template->renderBodyFor(null, 'subscriber@example.com'));
    }
}
