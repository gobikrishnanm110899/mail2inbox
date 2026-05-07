<?php

namespace App\Livewire\Admin;

use App\Models\Client;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Models\Invoice;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Admin Dashboard | Eamil')]
class Dashboard extends Component
{
    public function render()
    {
        $stats = [
            'clients' => Client::query()->count(),
            'brands' => Company::query()->count(),
            'campaigns' => EmailCampaign::query()->count(),
            'credits_used' => EmailCampaign::query()->sum('credits_deducted_count'),
            'bounced' => EmailLog::query()->where('status', EmailLog::STATUS_BOUNCED)->count(),
            'active_clients' => Client::query()->where('status', 'active')->count(),
            'suspended_clients' => Client::query()->where('status', 'suspended')->count(),
            'live_runs' => EmailCampaign::query()->whereIn('status', [
                EmailCampaign::STATUS_QUEUED,
                EmailCampaign::STATUS_PROCESSING,
                EmailCampaign::STATUS_PAUSED,
            ])->count(),
            'retry_queue' => EmailLog::query()
                ->where('status', EmailLog::STATUS_PENDING)
                ->whereNotNull('response')
                ->where('response', '!=', '')
                ->count(),
            'emails_sent' => EmailLog::query()->where('status', EmailLog::STATUS_SENT)->count(),
            'revenue' => Invoice::query()->where('status', 'paid')->sum('amount'),
            'outstanding' => Invoice::query()->where('status', 'pending')->sum('amount'),
            'overdue_invoices' => Invoice::query()
                ->where('status', 'pending')
                ->whereDate('due_date', '<', now()->toDateString())
                ->count(),
            'current_month_billings' => Invoice::query()
                ->whereDate('billing_month', now()->startOfMonth()->toDateString())
                ->sum('amount'),
        ];

        return view('livewire.admin.dashboard', [
            'stats' => $stats,
            'accountSummaries' => $this->accountSummaries($stats),
            'recentClients' => Client::query()
                ->with(['plan', 'mailSetting'])
                ->withCount(['companyProfiles', 'emailContacts', 'emailLists', 'emailTemplates', 'emailCampaigns'])
                ->latest()
                ->take(4)
                ->get(),
            'hasMoreClients' => Client::query()->count() > 4,
            'recentCampaigns' => EmailCampaign::query()
                ->with(['client', 'template', 'emailList'])
                ->withCount([
                    'recipients as sent_recipients_count' => fn ($query) => $query->where('status', EmailLog::STATUS_SENT),
                    'recipients as bounced_recipients_count' => fn ($query) => $query->where('status', EmailLog::STATUS_BOUNCED),
                ])
                ->latest()
                ->take(6)
                ->get(),
        ]);
    }

    protected function accountSummaries(array $stats): Collection
    {
        $accounts = Client::query()
            ->with('plan')
            ->withCount(['companyProfiles', 'emailContacts', 'emailLists', 'emailTemplates', 'emailCampaigns'])
            ->orderBy('name')
            ->get();

        if ($accounts->isEmpty()) {
            return collect();
        }

        $campaignAggregates = DB::table('email_logs')
            ->join('email_campaigns', 'email_campaigns.id', '=', 'email_logs.campaign_id')
            ->join('brands', 'brands.id', '=', 'email_campaigns.client_id')
            ->selectRaw('brands.client_id as account_id')
            ->selectRaw('COALESCE(SUM(CASE WHEN email_logs.status = ? THEN 1 ELSE 0 END), 0) as sent_total', [EmailLog::STATUS_SENT])
            ->selectRaw('COALESCE(SUM(CASE WHEN email_logs.status = ? THEN 1 ELSE 0 END), 0) as bounced_total', [EmailLog::STATUS_BOUNCED])
            ->groupBy('brands.client_id')
            ->get()
            ->keyBy('account_id');

        $contactsTotal = max(1, (int) $accounts->sum('email_contacts_count'));
        $campaignsTotal = max(1, (int) $accounts->sum('email_campaigns_count'));
        $sentTotal = max(1, (int) ($stats['emails_sent'] ?? 0));

        return $accounts->map(function (Client $account) use ($campaignAggregates, $contactsTotal, $campaignsTotal, $sentTotal) {
            $aggregate = $campaignAggregates->get($account->id);
            $contacts = (int) ($account->email_contacts_count ?? 0);
            $campaigns = (int) ($account->email_campaigns_count ?? 0);
            $sent = (int) ($aggregate?->sent_total ?? 0);
            $bounced = (int) ($aggregate?->bounced_total ?? 0);
            $deliveryBase = max(1, $sent + $bounced);

            return [
                'id' => $account->id,
                'name' => $account->company_name ?: $account->name,
                'email' => $account->email,
                'status' => $account->status ?: 'active',
                'plan' => $account->plan?->name ?? 'No plan',
                'credits' => (int) ($account->credits ?? 0),
                'companies' => (int) ($account->company_profiles_count ?? 0),
                'contacts' => $contacts,
                'lists' => (int) ($account->email_lists_count ?? 0),
                'templates' => (int) ($account->email_templates_count ?? 0),
                'campaigns' => $campaigns,
                'sent' => $sent,
                'bounced' => $bounced,
                'delivery_rate' => (int) round(($sent / $deliveryBase) * 100),
                'contact_share' => (int) round(($contacts / $contactsTotal) * 100),
                'campaign_share' => (int) round(($campaigns / $campaignsTotal) * 100),
                'sent_share' => (int) round(($sent / $sentTotal) * 100),
            ];
        });
    }
}
