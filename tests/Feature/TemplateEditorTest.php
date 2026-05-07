<?php

namespace Tests\Feature;

use App\Livewire\Client\TemplateEditor as TemplateEditorComponent;
use App\Livewire\Client\TemplateManager;
use App\Models\Client;
use App\Models\Company;
use App\Models\EmailTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TemplateEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_editor_page_shows_existing_values_in_the_rebuilt_editor(): void
    {
        [$account, $client] = $this->createWorkspace();
        $template = $client->emailTemplates()->create([
            'title' => 'Existing Template',
            'subject' => 'Hello {{name}}',
            'body' => '<p>Existing body</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 100,
        ]);

        $response = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->get(route('client.templates.edit', ['template' => $template->id]));

        $response->assertOk();
        $response->assertSee('wire:submit="saveTemplate"', false);
        $response->assertSee('data-template-editor-root', false);
        $response->assertSee('value="Existing Template"', false);
        $response->assertSee('value="Hello {{name}}"', false);
        $response->assertSee('&lt;p&gt;Existing body&lt;/p&gt;', false);
        $response->assertSee('tinymce.min.js', false);
        $response->assertSee('cropper.min.js', false);
    }

    public function test_client_can_create_a_template_from_the_editor_component(): void
    {
        [$account, $client] = $this->createWorkspace();
        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        $component = Livewire::test(TemplateEditorComponent::class)
            ->set('title', 'Spring Launch')
            ->set('subject', 'Hello {{name}}')
            ->set('body', '<p>Launch body</p>')
            ->call('saveTemplate')
            ->assertHasNoErrors();

        $template = EmailTemplate::query()
            ->where('client_id', $client->id)
            ->where('title', 'Spring Launch')
            ->firstOrFail();

        $component->assertRedirect(route('client.templates.edit', ['template' => $template->id]));

        $this->assertSame('Hello {{name}}', $template->subject);
        $this->assertStringStartsWith('<p>Launch body</p>', $template->body);
        $this->assertStringContainsString('data-eamil-unsubscribe="true"', $template->body);
        $this->assertStringContainsString('{{unsubscribe_url}}', $template->body);
    }

    public function test_client_can_update_an_existing_template_from_the_editor_component(): void
    {
        [$account, $client] = $this->createWorkspace();
        $template = $client->emailTemplates()->create([
            'title' => 'Original Template',
            'subject' => 'Original subject',
            'body' => '<p>Original body</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 100,
        ]);

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        Livewire::test(TemplateEditorComponent::class, ['template' => $template->id])
            ->set('title', 'Updated Template')
            ->set('subject', 'Updated subject')
            ->set('body', '<p>Updated body</p>')
            ->call('saveTemplate')
            ->assertHasNoErrors();

        $template->refresh();

        $this->assertSame('Updated Template', $template->title);
        $this->assertSame('Updated subject', $template->subject);
        $this->assertStringStartsWith('<p>Updated body</p>', $template->body);
        $this->assertStringContainsString('data-eamil-unsubscribe="true"', $template->body);
        $this->assertStringContainsString('{{unsubscribe_url}}', $template->body);

        $this->assertDatabaseHas('email_templates', [
            'id' => $template->id,
            'client_id' => $client->id,
            'title' => 'Updated Template',
            'subject' => 'Updated subject',
        ]);
    }

    public function test_client_can_duplicate_template_from_template_manager(): void
    {
        [$account, $client] = $this->createWorkspace();
        $template = $client->emailTemplates()->create([
            'title' => 'Existing Template',
            'subject' => 'Existing subject',
            'body' => '<p>Existing body</p>',
            'from_name' => 'Sender',
            'from_address' => 'sender@example.test',
            'reply_to_name' => 'Reply',
            'reply_to_address' => 'reply@example.test',
            'batch_size' => 250,
        ]);

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        Livewire::test(TemplateManager::class)
            ->call('openDuplicateModal', $template->id)
            ->assertSet('showDuplicateModal', true)
            ->assertSet('duplicateTitle', 'Existing Template')
            ->call('duplicateTemplate')
            ->assertHasNoErrors()
            ->assertSet('showDuplicateModal', false);

        $copies = EmailTemplate::query()
            ->where('client_id', $client->id)
            ->where('title', 'Existing Template')
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $copies);
        $copy = $copies->last();
        $this->assertNotSame($template->id, $copy->id);
        $this->assertSame('Existing subject', $copy->subject);
        $this->assertSame('<p>Existing body</p>', $copy->body);
        $this->assertSame('sender@example.test', $copy->from_address);
        $this->assertSame(250, $copy->batch_size);
    }

    private function createWorkspace(): array
    {
        $account = Client::factory()->create(['plan_id' => null]);
        $company = Company::factory()->create(['client_id' => $account->id, 'plan_id' => $account->plan_id, 'credits' => $account->credits]);

        return [$account, $company];
    }
}
