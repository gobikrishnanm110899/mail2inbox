<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\HasClientProfile;
use App\Models\EmailTemplate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Email Template Editor | Eamil')]
class TemplateEditor extends Component
{
    use HasClientProfile;
    public ?int $templateId = null;

    public string $title = '';

    public string $subject = '';

    public string $body = '';

    public function mount($template = null): void
    {
        if ($template !== null) {
            $this->loadTemplate((int) $template);
        }
    }

    public function updated(string $property): void
    {
        if (! in_array($property, $this->draftFields(), true)) {
            return;
        }

        $this->validateOnly($property, $this->rules());
    }

    public function saveTemplate()
    {
        $this->normalizeFormState();

        $validated = $this->validate($this->rules());
        $client = $this->clientProfile();
        $payload = $this->payload($validated);

        if ($this->templateId) {
            $template = $this->ownedTemplate($this->templateId);
            $template->update($payload);
            $this->resetValidation();
            session()->flash('success', 'Template updated.');

            return;
        }

        $template = $client->emailTemplates()->create($payload);

        return redirect()
            ->route('client.templates.edit', ['template' => $template->id])
            ->with('success', 'Template created.');
    }

    public function render()
    {
        return view('livewire.client.template-editor', [
            'sampleTokens' => [
                'name' => '{{name}}',
                'email' => '{{email}}',
            ],
        ]);
    }

    protected function loadTemplate(int $templateId): void
    {
        $template = $this->ownedTemplate($templateId);

        $this->templateId = $template->id;
        $this->title = $template->title;
        $this->subject = $template->subject;
        $this->body = $template->body;
        $this->resetValidation();
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ];
    }

    protected function payload(array $validated): array
    {
        return [
            'title' => trim($validated['title']),
            'subject' => trim($validated['subject']),
            'body' => EmailTemplate::ensureUnsubscribePlaceholder(trim($validated['body'])),
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => $this->resolveBatchSize(),
        ];
    }

    protected function resolveBatchSize(): int
    {
        if (! $this->templateId) {
            return 100;
        }

        $existing = $this->ownedTemplate($this->templateId);

        return max(100, (int) ($existing->batch_size ?: 100));
    }

    protected function normalizeFormState(): void
    {
        $this->title = trim($this->title);
        $this->subject = trim($this->subject);
        $this->body = trim($this->body);
    }

    protected function ownedTemplate(int $templateId): EmailTemplate
    {
        return $this->clientProfile()->emailTemplates()->findOrFail($templateId);
    }

    protected function draftFields(): array
    {
        return [
            'title',
            'subject',
            'body',
        ];
    }

}
