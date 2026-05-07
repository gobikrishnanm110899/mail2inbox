<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\Client;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailList;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Import;
use App\Models\Invoice;
use App\Models\UnsubscribeLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

trait QueriesClientWorkspaceData
{
    protected function companies(Client $client): Collection
    {
        return Company::query()
            ->where('client_id', $client->id)
            ->with(['plan', 'mailSetting', 'brandFromEmails'])
            ->withCount(['emailContacts', 'emailLists', 'emailTemplates', 'emailCampaigns'])
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (Company $company): Company {
                $delivery = $this->companyDeliverySummary($company);
                $totalContacts = (int) ($company->email_contacts_count ?? 0);
                $validContacts = $this->validContactsCountForCompany($company);

                $company->setAttribute('sent_recipients_count', $delivery['sent']);
                $company->setAttribute('pending_recipients_count', $delivery['pending']);
                $company->setAttribute('failed_recipients_count', $delivery['failed']);
                $company->setAttribute('bounced_recipients_count', $delivery['bounced']);
                $company->setAttribute('valid_contacts_count', $validContacts);
                $company->setAttribute('invalid_contacts_count', max(0, $totalContacts - $validContacts));
                $company->setAttribute('active_campaigns_count', EmailCampaign::query()
                    ->where('client_id', $company->id)
                    ->whereIn('status', $this->activeCampaignStatuses())
                    ->count());
                $company->setAttribute('pending_invoices_count', Invoice::query()
                    ->where('client_id', $company->id)
                    ->where('status', 'pending')
                    ->count());
                $company->setAttribute('unsubscribes_count', UnsubscribeLog::query()
                    ->where('company_id', $company->id)
                    ->count());

                return $company;
            });
    }

    protected function recentLists(Client $client): Collection
    {
        return EmailList::query()
            ->whereIn('company_id', $this->workspaceCompanyIds($client))
            ->with('company:id,name,email')
            ->withCount(['contacts', 'campaigns'])
            ->orderByDesc('updated_at')
            ->take(5)
            ->get();
    }

    protected function recentCampaigns(Client $client): Collection
    {
        return EmailCampaign::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->with(['client:id,name,email', 'template:id,title', 'emailList:id,name'])
            ->withCount([
                'recipients as sent_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_SENT),
                'recipients as pending_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_PENDING),
                'recipients as failed_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_FAILED),
                'recipients as bounced_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_BOUNCED),
            ])
            ->latest('updated_at')
            ->take(5)
            ->get();
    }

    protected function recentTemplates(Client $client): Collection
    {
        return EmailTemplate::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->with(['client:id,name,email', 'latestCampaign.emailList:id,name'])
            ->withCount(['campaigns', 'activeCampaigns'])
            ->latest('updated_at')
            ->take(5)
            ->get();
    }

    protected function recentInvoices(Client $client): Collection
    {
        return Invoice::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->with('client:id,name,email')
            ->latest()
            ->take(5)
            ->get();
    }

    protected function contactsQuery(Client $client): Builder
    {
        $search = trim($this->audienceSearch);
        $companyIds = $this->workspaceCompanyIds($client);

        return EmailContact::query()
            ->whereIn('company_id', $companyIds)
            ->with([
                'client:id,name,email',
                'emailLists' => fn ($query) => $query->whereIn('lists.company_id', $companyIds)->orderBy('name'),
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function (Builder $nested) use ($like): void {
                    $nested
                        ->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('extra_data', 'like', $like)
                        ->orWhereHas('emailLists', fn (Builder $listQuery) => $listQuery->where('name', 'like', $like));
                });
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id');
    }

    protected function listsQuery(Client $client): Builder
    {
        $search = trim($this->audienceSearch);

        return EmailList::query()
            ->whereIn('company_id', $this->workspaceCompanyIds($client))
            ->with('company:id,name,email')
            ->when($search !== '', fn (Builder $query) => $query->where('name', 'like', '%'.$search.'%'))
            ->withCount(['contacts', 'campaigns'])
            ->latest();
    }

    protected function audienceLists(Client $client): LengthAwarePaginator
    {
        $lists = $this->listsQuery($client)->paginate(10, ['*'], 'listsPage');

        $lists->getCollection()->transform(function (EmailList $list): EmailList {
            $validCount = $this->validContactsCountForList($list);
            $contactsCount = (int) ($list->contacts_count ?? 0);

            $list->setAttribute('valid_contacts_count', $validCount);
            $list->setAttribute('invalid_contacts_count', max(0, $contactsCount - $validCount));
            $list->setAttribute('unsubscribed_contacts_count', $this->unsubscribedContactsCountForList($list));

            return $list;
        });

        return $lists;
    }

    protected function imports(Client $client): Collection
    {
        return Import::query()
            ->whereIn('company_id', $this->workspaceCompanyIds($client))
            ->with('client:id,name,email')
            ->latest('last_imported_at')
            ->latest()
            ->take(6)
            ->get();
    }

    protected function templatesQuery(Client $client): Builder
    {
        $search = trim($this->templateSearch);

        return EmailTemplate::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->with(['client:id,name,email', 'latestCampaign.emailList:id,name'])
            ->withCount(['campaigns', 'activeCampaigns'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function (Builder $nested) use ($like): void {
                    $nested
                        ->where('title', 'like', $like)
                        ->orWhere('subject', 'like', $like)
                        ->orWhere('body', 'like', $like);
                });
            })
            ->latest();
    }

    protected function campaignsQuery(Client $client): Builder
    {
        return EmailCampaign::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->with(['client:id,name,email', 'template:id,title,subject', 'emailList:id,name'])
            ->withCount([
                'recipients as sent_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_SENT),
                'recipients as pending_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_PENDING),
                'recipients as failed_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_FAILED),
                'recipients as bounced_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_BOUNCED),
            ])
            ->when($this->campaignStatusFilter !== '', fn (Builder $query) => $query->where('status', $this->campaignStatusFilter))
            ->latest();
    }

    protected function selectedCampaign(Client $client): ?EmailCampaign
    {
        $selectedId = $this->selectedCampaignId ?: EmailCampaign::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->latest()
            ->value('id');

        if (! $selectedId) {
            return null;
        }

        return EmailCampaign::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->with(['client:id,name,email', 'template:id,title,subject', 'emailList:id,name'])
            ->find($selectedId);
    }

    protected function selectedTemplate(Client $client): ?EmailTemplate
    {
        if (! $this->selectedTemplateId) {
            return null;
        }

        return EmailTemplate::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->with(['client:id,name,email'])
            ->find($this->selectedTemplateId);
    }

    protected function recipientStats(EmailCampaign $campaign): array
    {
        $summary = $campaign->recipients()
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as sent_total', [EmailLog::STATUS_SENT])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as pending_total', [EmailLog::STATUS_PENDING])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? AND response IS NOT NULL AND response != ? THEN 1 ELSE 0 END), 0) as retry_total', [EmailLog::STATUS_PENDING, ''])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as failed_total', [EmailLog::STATUS_FAILED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as bounced_total', [EmailLog::STATUS_BOUNCED])
            ->first();

        $sent = (int) ($summary?->sent_total ?? 0);
        $pending = (int) ($summary?->pending_total ?? 0);
        $retry = (int) ($summary?->retry_total ?? 0);
        $failed = (int) ($summary?->failed_total ?? 0);
        $bounced = (int) ($summary?->bounced_total ?? 0);

        return [
            'total' => max((int) $campaign->total, $sent + $pending + $failed + $bounced),
            'sent' => $sent,
            'pending' => $pending,
            'queued' => max(0, $pending - $retry),
            'retry' => $retry,
            'failed' => $failed,
            'bounced' => $bounced,
        ];
    }

    protected function recipientsQuery(EmailCampaign $campaign, string $search): Builder|HasMany
    {
        $query = $campaign->recipients();

        $this->applyRecipientStatus($query, $this->recipientStatusFilter);

        if ($search !== '') {
            $query->where(function (Builder $nested) use ($search): void {
                $like = '%'.$search.'%';
                $nested
                    ->where('contact_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('response', 'like', $like);
            });
        }

        return $query
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'sent' THEN 1 WHEN 'failed' THEN 2 ELSE 3 END")
            ->orderByDesc('sent_at')
            ->orderByDesc('last_attempt_at')
            ->orderBy('id');
    }

    protected function logsQuery(Client $client): Builder
    {
        $search = trim($this->historySearch);
        $campaignId = (int) $this->historyCampaignFilter;

        $query = EmailLog::query()
            ->whereHas('campaign', function (Builder $campaignQuery) use ($client, $campaignId): void {
                $campaignQuery
                    ->whereIn('client_id', $this->workspaceCompanyIds($client))
                    ->when($campaignId > 0, fn (Builder $query) => $query->whereKey($campaignId));
            })
            ->with(['campaign:id,client_id,name,from_address,template_id,list_id,status', 'campaign.client:id,name,email', 'campaign.template:id,title', 'campaign.emailList:id,name'])
            ->when($search !== '', function (Builder $logQuery) use ($search): void {
                $like = '%'.$search.'%';
                $logQuery->where(function (Builder $nested) use ($like): void {
                    $nested
                        ->where('contact_name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('response', 'like', $like);
                });
            });

        $this->applyRecipientStatus($query, $this->historyStatusFilter ?: 'all');

        return $query->latest('id');
    }

    protected function historyCampaignOptions(Client $client): Collection
    {
        return EmailCampaign::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->with(['client:id,name,email', 'template:id,title'])
            ->latest()
            ->get(['id', 'client_id', 'template_id', 'name', 'from_address', 'status', 'created_at']);
    }

    protected function unsubscribeCompanies(Client $client): Collection
    {
        return Company::query()
            ->whereIn('id', $this->accountCompanyIds($client))
            ->orderBy('name')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    protected function unsubscribesQuery(Client $client): Builder
    {
        $companyIds = $this->accountCompanyIds($client);
        $companyId = (int) $this->unsubscribeCompanyFilter;

        if (! $companyIds->contains($companyId)) {
            $companyId = (int) ($companyIds->first() ?? 0);
            $this->unsubscribeCompanyFilter = $companyId > 0 ? (string) $companyId : '';
        }

        $search = trim($this->unsubscribeSearch);

        return UnsubscribeLog::query()
            ->where('company_id', $companyId)
            ->with(['company:id,name,email', 'template:id,title'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested
                        ->where('email', 'like', '%'.$search.'%')
                        ->orWhereHas('template', fn (Builder $templateQuery) => $templateQuery->where('title', 'like', '%'.$search.'%'));
                });
            })
            ->latest('unsubscribed_at')
            ->latest();
    }

    protected function applyRecipientStatus(Builder|HasMany $query, string $status): void
    {
        match ($status) {
            'pending' => $query->where('status', EmailLog::STATUS_PENDING),
            'queued' => $query->where('status', EmailLog::STATUS_PENDING)
                ->where(function (Builder $pendingQuery): void {
                    $pendingQuery->whereNull('response')
                        ->orWhere('response', '');
                }),
            'retry' => $query->where('status', EmailLog::STATUS_PENDING)
                ->whereNotNull('response')
                ->where('response', '!=', ''),
            'sent' => $query->where('status', EmailLog::STATUS_SENT),
            'failed' => $query->where('status', EmailLog::STATUS_FAILED),
            'bounced' => $query->where('status', EmailLog::STATUS_BOUNCED),
            default => null,
        };
    }
}
