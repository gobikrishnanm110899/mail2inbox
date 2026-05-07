<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\HasClientProfile;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailTemplate;
use App\Traits\HasPagination;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.client')]
#[Title('Email Templates | Eamil')]
class TemplateManager extends Component
{
    use HasPagination;
    use HasClientProfile;

    public string $search = '';

    public bool $showDuplicateModal = false;

    public ?int $duplicateTemplateId = null;

    public string $duplicateTitle = '';

    public function openDuplicateModal(int $templateId): void
    {
        $template = $this->ownedTemplate($templateId);

        $this->duplicateTemplateId = $template->id;
        $this->duplicateTitle = (string) $template->title;
        $this->showDuplicateModal = true;
        $this->resetErrorBag(['duplicateTitle']);
    }

    public function closeDuplicateModal(): void
    {
        $this->showDuplicateModal = false;
        $this->duplicateTemplateId = null;
        $this->duplicateTitle = '';
        $this->resetErrorBag(['duplicateTitle']);
    }

    public function duplicateTemplate(): void
    {
        $validated = $this->validate([
            'duplicateTitle' => ['required', 'string', 'max:255'],
        ]);

        if (! $this->duplicateTemplateId) {
            $this->closeDuplicateModal();

            return;
        }

        $template = $this->ownedTemplate($this->duplicateTemplateId);

        $copy = $template->replicate([
            'created_at',
            'updated_at',
        ]);
        $copy->title = trim($validated['duplicateTitle']);
        $copy->save();

        $this->closeDuplicateModal();
        session()->flash('success', 'Template duplicated.');
    }

    public function deleteTemplate(int $templateId): void
    {
        $template = $this->ownedTemplate($templateId);

        if ($template->hasActiveCampaigns()) {
            session()->flash('error', 'Draft has an active campaign. Pause or complete it before deleting.');

            return;
        }

        $template->delete();

        session()->flash('success', 'Campaign draft deleted.');
    }

    public function render()
    {
        $client = $this->clientProfile();
        $search = trim($this->search);
        $activeStatuses = $this->activeCampaignStatuses();

        $templates = $this->templatesQuery($client, $search)
            ->with(['latestCampaign.emailList:id,name'])
            ->withCount([
                'campaigns',
                'campaigns as active_campaigns_count' => fn ($query) => $query->whereIn('status', $activeStatuses),
            ])
            ->latest()
            ->paginate(8);

        $templates->getCollection()->transform(function (EmailTemplate $template) {
            $template->setAttribute('ui_status_label', $this->statusLabel($template));
            $template->setAttribute('ui_status_classes', $this->statusClasses($template));
            $template->setAttribute('ui_has_tokens', $this->hasTokens($template));

            return $template;
        });

        $templateTable = (new EmailTemplate())->getTable();
        $campaignTable = (new EmailCampaign())->getTable();
        $templateStats = EmailTemplate::query()
            ->from($templateTable.' as templates')
            ->leftJoin($campaignTable.' as campaigns', 'campaigns.template_id', '=', 'templates.id')
            ->where('templates.client_id', $client->id)
            ->selectRaw('COUNT(DISTINCT templates.id) as drafts_total')
            ->selectRaw('COUNT(DISTINCT CASE WHEN campaigns.id IS NULL THEN templates.id END) as ready_total')
            ->selectRaw('COUNT(DISTINCT CASE WHEN campaigns.id IS NOT NULL THEN templates.id END) as in_use_total')
            ->selectRaw('COUNT(DISTINCT CASE WHEN templates.from_name IS NOT NULL OR templates.from_address IS NOT NULL OR templates.reply_to_name IS NOT NULL OR templates.reply_to_address IS NOT NULL THEN templates.id END) as overrides_total')
            ->selectRaw('COUNT(DISTINCT CASE WHEN campaigns.status IN (?, ?, ?) THEN templates.id END) as locked_total', $activeStatuses)
            ->first();

        $campaignStats = $client->emailCampaigns()
            ->whereNotNull('template_id')
            ->selectRaw('COALESCE(SUM(sent), 0) as sent_total')
            ->first();

        return view('livewire.client.template-manager', [
            'templates' => $templates,
            'normalizedSearch' => $search,
            'stats' => [
                'drafts' => (int) ($templateStats?->drafts_total ?? 0),
                'ready' => (int) ($templateStats?->ready_total ?? 0),
                'in_use' => (int) ($templateStats?->in_use_total ?? 0),
                'overrides' => (int) ($templateStats?->overrides_total ?? 0),
                'locked' => (int) ($templateStats?->locked_total ?? 0),
                'sent' => (int) ($campaignStats?->sent_total ?? 0),
            ],
        ]);
    }

    protected function templatesQuery(Company $client, string $search): Builder
    {
        return EmailTemplate::query()
            ->where('client_id', $client->id)
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $nestedQuery) use ($search) {
                    $like = '%'.$search.'%';

                    $nestedQuery
                        ->where('title', 'like', $like)
                        ->orWhere('subject', 'like', $like);
                });
            });
    }

    protected function statusLabel(EmailTemplate $template): string
    {
        if ($template->active_campaigns_count > 0) {
            return 'Locked';
        }

        return $template->campaigns_count > 0 ? 'In use' : 'Ready';
    }

    protected function statusClasses(EmailTemplate $template): string
    {
        if ($template->active_campaigns_count > 0) {
            return 'bg-amber-100 text-amber-700';
        }

        return $template->campaigns_count > 0
            ? 'bg-blue-100 text-blue-700'
            : 'bg-emerald-100 text-emerald-700';
    }

    protected function hasTokens(EmailTemplate $template): bool
    {
        $nameToken = chr(123).chr(123).'name'.chr(125).chr(125);
        $emailToken = chr(123).chr(123).'email'.chr(125).chr(125);

        return str_contains((string) $template->body, $nameToken)
            || str_contains((string) $template->body, $emailToken)
            || str_contains((string) $template->subject, $nameToken)
            || str_contains((string) $template->subject, $emailToken);
    }

    protected function ownedTemplate(int $templateId): EmailTemplate
    {
        return $this->clientProfile()->emailTemplates()->findOrFail($templateId);
    }

    protected function activeCampaignStatuses(): array
    {
        return [
            EmailCampaign::STATUS_QUEUED,
            EmailCampaign::STATUS_PROCESSING,
            EmailCampaign::STATUS_PAUSED,
        ];
    }

}
