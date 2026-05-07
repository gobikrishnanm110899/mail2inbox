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
use Illuminate\Database\Eloquent\Builder;
use App\Models\UnsubscribeLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait BuildsClientWorkspaceSummaries
{
    protected function workspaceStats(Client $client, array $delivery): array
    {
        $companyIds = $this->workspaceCompanyIds($client);
        $validContacts = $this->validContactsCount($client);
        $totalContacts = (int) ($client->email_contacts_count ?? 0);
        $pendingInvoices = Invoice::query()
            ->whereIn('client_id', $companyIds)
            ->where('status', 'pending')
            ->sum('amount');

        return [
            'contacts' => $totalContacts,
            'valid_contacts' => $validContacts,
            'invalid_contacts' => max(0, $totalContacts - $validContacts),
            'lists' => (int) ($client->email_lists_count ?? 0),
            'templates' => (int) ($client->email_templates_count ?? 0),
            'campaigns' => (int) ($client->email_campaigns_count ?? 0),
            'active_campaigns' => EmailCampaign::query()
                ->whereIn('client_id', $companyIds)
                ->whereIn('status', $this->activeCampaignStatuses())
                ->count(),
            'sent' => $delivery['sent'],
            'pending' => $delivery['pending'],
            'queued' => $delivery['queued'],
            'retry' => $delivery['retry'],
            'failed' => $delivery['failed'],
            'bounced' => $delivery['bounced'],
            'pending_invoices' => (int) ($client->pending_invoices_count ?? 0),
            'pending_invoice_amount' => (float) $pendingInvoices,
        ];
    }

    protected function deliverySummary(Client $client): array
    {
        $companyIds = $this->workspaceCompanyIds($client);

        $summary = EmailLog::query()
            ->whereHas('campaign', fn (Builder $query) => $query->whereIn('client_id', $companyIds))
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
            'sent' => $sent,
            'pending' => $pending,
            'queued' => max(0, $pending - $retry),
            'retry' => $retry,
            'failed' => $failed,
            'bounced' => $bounced,
            'total' => $sent + $pending + $failed + $bounced,
        ];
    }

    protected function campaignStatusCounts(Client $client): array
    {
        return EmailCampaign::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }

    protected function audienceSummary(Client $client): array
    {
        $companyIds = $this->workspaceCompanyIds($client);
        $totalContacts = (int) ($client->email_contacts_count ?? 0);
        $validContacts = $this->validContactsCount($client);

        return [
            'total_contacts' => $totalContacts,
            'valid_contacts' => $validContacts,
            'invalid_contacts' => max(0, $totalContacts - $validContacts),
            'unsubscribed' => UnsubscribeLog::query()->whereIn('company_id', $companyIds)->count(),
            'lists' => EmailList::query()->whereIn('company_id', $companyIds)->count(),
        ];
    }

    protected function listSummary(Client $client): array
    {
        $lists = EmailList::query()
            ->whereIn('company_id', $this->workspaceCompanyIds($client))
            ->withCount(['contacts', 'campaigns'])
            ->get();

        return [
            'total_lists' => $lists->count(),
            'total_memberships' => (int) $lists->sum('contacts_count'),
            'campaign_usage' => (int) $lists->sum('campaigns_count'),
            'columns_total' => (int) $lists->sum(fn (EmailList $list): int => (int) ($list->column_count ?? 0)),
        ];
    }

    protected function importSummary(Client $client): array
    {
        $query = Import::query()->whereIn('company_id', $this->workspaceCompanyIds($client));

        return [
            'total_imports' => (clone $query)->count(),
            'total_rows' => (int) (clone $query)->sum('total_count'),
            'valid_rows' => (int) (clone $query)->sum('valid_count'),
            'invalid_rows' => (int) (clone $query)->sum('invalid_count'),
        ];
    }

    protected function campaignSummary(Client $client, array $delivery): array
    {
        $statusCounts = $this->campaignStatusCounts($client);

        return [
            'total_runs' => array_sum($statusCounts),
            'active_runs' => ($statusCounts[EmailCampaign::STATUS_QUEUED] ?? 0)
                + ($statusCounts[EmailCampaign::STATUS_PROCESSING] ?? 0)
                + ($statusCounts[EmailCampaign::STATUS_PAUSED] ?? 0),
            'completed_runs' => ($statusCounts[EmailCampaign::STATUS_COMPLETED] ?? 0)
                + ($statusCounts[EmailCampaign::STATUS_COMPLETED_WITH_ERRORS] ?? 0),
            'failed_runs' => $statusCounts[EmailCampaign::STATUS_FAILED] ?? 0,
            'queued_runs' => $statusCounts[EmailCampaign::STATUS_QUEUED] ?? 0,
            'sent_recipients' => $delivery['sent'],
            'pending_recipients' => $delivery['pending'],
            'failed_recipients' => $delivery['failed'],
            'bounced_recipients' => $delivery['bounced'],
        ];
    }

    protected function historySummary(Client $client): array
    {
        $query = $this->logsQuery($client);

        return [
            'total' => (clone $query)->count(),
            'sent' => (clone $query)->where('status', EmailLog::STATUS_SENT)->count(),
            'pending' => (clone $query)->where('status', EmailLog::STATUS_PENDING)->count(),
            'queued' => (clone $query)
                ->where('status', EmailLog::STATUS_PENDING)
                ->where(function (Builder $pendingQuery): void {
                    $pendingQuery->whereNull('response')
                        ->orWhere('response', '');
                })
                ->count(),
            'retry' => (clone $query)
                ->where('status', EmailLog::STATUS_PENDING)
                ->whereNotNull('response')
                ->where('response', '!=', '')
                ->count(),
            'failed' => (clone $query)->where('status', EmailLog::STATUS_FAILED)->count(),
            'bounced' => (clone $query)->where('status', EmailLog::STATUS_BOUNCED)->count(),
        ];
    }

    protected function unsubscribeSummary(Client $client): array
    {
        $query = UnsubscribeLog::query()->whereIn('company_id', $this->workspaceCompanyIds($client));

        return [
            'total' => (clone $query)->count(),
            'unique_emails' => (clone $query)->distinct('email')->count('email'),
            'removed_lists_total' => (int) (clone $query)->sum('removed_lists_count'),
        ];
    }

    protected function workspaceEvents(Client $client): Collection
    {
        $events = collect();

        $this->recentCampaigns($client)->each(function (EmailCampaign $campaign) use ($events): void {
            $events->push([
                'page' => 'Campaigns',
                'title' => ($campaign->name ?: 'Run #'.$campaign->id).' | '.str($campaign->status)->headline(),
                'detail' => ($campaign->client?->company_name ?: $campaign->client?->name ?: 'Company').' | '.($campaign->template?->title ?? 'Template removed').' to '.($campaign->emailList?->name ?? 'List removed'),
                'at' => $campaign->updated_at,
            ]);
        });

        $this->recentLists($client)->each(function (EmailList $list) use ($events): void {
            $events->push([
                'page' => 'Email Lists',
                'title' => $list->name,
                'detail' => ($list->company?->company_name ?: $list->company?->name ?: 'Company').' | '.number_format((int) $list->contacts_count).' contacts | '.number_format((int) $list->campaigns_count).' runs',
                'at' => $list->updated_at,
            ]);
        });

        $this->recentTemplates($client)->each(function (EmailTemplate $template) use ($events): void {
            $events->push([
                'page' => 'Templates',
                'title' => $template->title,
                'detail' => ($template->client?->company_name ?: $template->client?->name ?: 'Company').' | '.$template->subject,
                'at' => $template->updated_at,
            ]);
        });

        EmailContact::query()
            ->whereIn('company_id', $this->workspaceCompanyIds($client))
            ->with('client:id,name,email')
            ->latest('updated_at')
            ->take(5)
            ->get()
            ->each(function (EmailContact $contact) use ($events): void {
                $events->push([
                    'page' => 'Contacts',
                    'title' => $contact->name ?: 'Unnamed contact',
                    'detail' => ($contact->client?->company_name ?: $contact->client?->name ?: 'Company').' | '.($contact->email ?: 'No email'),
                    'at' => $contact->updated_at,
                ]);
            });

        $this->recentInvoices($client)->each(function (Invoice $invoice) use ($events): void {
            $events->push([
                'page' => 'Billing',
                'title' => $invoice->invoice_number.' | '.str($invoice->status)->headline(),
                'detail' => ($invoice->client?->company_name ?: $invoice->client?->name ?: 'Company').' | '.$invoice->formatted_amount,
                'at' => $invoice->updated_at,
            ]);
        });

        if ($client->mailSetting) {
            $events->push([
                'page' => 'Settings',
                'title' => 'Mail settings updated',
                'detail' => ($client->mailSetting->from_address ?: 'No sender').' | '.($client->mailSetting->domain_name ?: 'No domain'),
                'at' => $client->mailSetting->updated_at,
            ]);
        }

        return $events
            ->filter(fn (array $event): bool => $event['at'] !== null)
            ->sortByDesc('at')
            ->take(12)
            ->values();
    }

    protected function validContactsCount(Client $client): int
    {
        return $this->validContactsCountForCompanyIds($this->workspaceCompanyIds($client));
    }

    protected function validContactsCountForCompany(Company $company): int
    {
        return $this->validContactsCountForCompanyIds([$company->id]);
    }

    protected function validContactsCountForList(EmailList $list): int
    {
        $emailPatternOperator = DB::connection()->getDriverName() === 'sqlite' ? 'LIKE' : 'REGEXP';
        $emailPattern = $emailPatternOperator === 'LIKE' ? '%@%.%' : $this->validEmailSqlPattern();

        return $list->contacts()
            ->where('contacts.company_id', $list->company_id)
            ->whereNotNull('contacts.email')
            ->whereRaw($this->normalizedEmailSqlExpression('contacts.email')." <> ''")
            ->whereRaw($this->normalizedEmailSqlExpression('contacts.email').' '.$emailPatternOperator.' ?', [$emailPattern])
            ->count();
    }

    protected function unsubscribedContactsCountForList(EmailList $list): int
    {
        return $list->contacts()
            ->where('contacts.company_id', $list->company_id)
            ->where(function (Builder $query): void {
                $query->where('contacts.status', 'unsubscribed')
                    ->orWhereNotNull('contacts.unsubscribed_at');
            })
            ->count();
    }

    protected function validContactsCountForCompanyIds(iterable $companyIds): int
    {
        $companyIds = collect($companyIds)
            ->filter(fn ($companyId): bool => (int) $companyId > 0)
            ->map(fn ($companyId): int => (int) $companyId)
            ->values();

        if ($companyIds->isEmpty()) {
            return 0;
        }

        $emailPatternOperator = DB::connection()->getDriverName() === 'sqlite' ? 'LIKE' : 'REGEXP';
        $emailPattern = $emailPatternOperator === 'LIKE' ? '%@%.%' : $this->validEmailSqlPattern();

        return EmailContact::query()
            ->whereIn('company_id', $companyIds)
            ->whereNotNull('email')
            ->whereRaw($this->normalizedEmailSqlExpression('email')." <> ''")
            ->whereRaw($this->normalizedEmailSqlExpression('email').' '.$emailPatternOperator.' ?', [$emailPattern])
            ->count();
    }

    protected function normalizedEmailSqlExpression(string $column): string
    {
        return sprintf(
            "LOWER(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(%s), ' ', ''), CHAR(9), ''), CHAR(10), ''), CHAR(13), ''))",
            $column
        );
    }

    protected function validEmailSqlPattern(): string
    {
        return '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$';
    }

    protected function activeCampaignStatuses(): array
    {
        return [
            EmailCampaign::STATUS_QUEUED,
            EmailCampaign::STATUS_PROCESSING,
            EmailCampaign::STATUS_PAUSED,
        ];
    }

    protected function companyDeliverySummary(Company $company): array
    {
        $summary = EmailLog::query()
            ->whereHas('campaign', fn (Builder $query) => $query->where('client_id', $company->id))
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as sent_total', [EmailLog::STATUS_SENT])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as pending_total', [EmailLog::STATUS_PENDING])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as failed_total', [EmailLog::STATUS_FAILED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as bounced_total', [EmailLog::STATUS_BOUNCED])
            ->first();

        return [
            'sent' => (int) ($summary?->sent_total ?? 0),
            'pending' => (int) ($summary?->pending_total ?? 0),
            'failed' => (int) ($summary?->failed_total ?? 0),
            'bounced' => (int) ($summary?->bounced_total ?? 0),
        ];
    }

    protected function profileComplete(Client $client): bool
    {
        foreach (['organization', 'company_name', 'company_email'] as $field) {
            if (blank($client->{$field} ?? null)) {
                return false;
            }
        }

        return true;
    }
}
