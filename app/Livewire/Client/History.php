<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\HasClientProfile;
use App\Models\Brand;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailList;
use App\Models\EmailLog;
use App\Traits\HasPagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

#[Layout('layouts.client')]
#[Title('History & Exports | Eamil')]
class History extends Component
{
    use HasPagination;
    use HasClientProfile;

    public string $search = '';
    public string $statusFilter = '';
    public string $listFilter = '';
    public string $campaignFilter = '';
    public string $historySection = 'campaigns';

    public function updatingSearch(): void
    {
        $this->resetHistoryPages();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetHistoryPages();
    }

    public function updatingListFilter(): void
    {
        $this->resetHistoryPages();
    }

    public function updatingCampaignFilter(): void
    {
        $this->resetHistoryPages();
    }

    public function focusList(int $listId): void
    {
        $this->listFilter = (string) $this->ownedList($listId)->id;
        $this->historySection = 'audience';
        $this->resetHistoryPages();
    }

    public function focusCampaign(int $campaignId): void
    {
        $this->campaignFilter = (string) $this->ownedCampaign($campaignId)->id;
        $this->historySection = 'campaigns';
        $this->resetHistoryPages();
    }

    public function setHistorySection(string $section): void
    {
        if (! in_array($section, ['audience', 'campaigns', 'recipients'], true)) {
            return;
        }

        $this->historySection = $section;
        $this->resetHistoryPages();
    }

    public function clearReportFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'listFilter', 'campaignFilter']);
        $this->resetHistoryPages();
    }

    public function exportListContacts(int $listId, string $type = 'all', string $format = 'csv')
    {
        $list = $this->ownedList($listId);
        $format = $this->normalizeExportFormat($format);
        $headers = $this->listHeaders();
        $filename = sprintf(
            '%s-%s.%s',
            Str::slug($list->name) ?: 'list',
            now()->format('Ymd_His'),
            $format
        );

        $query = $this->listContactsQuery($list);

        if ($format === 'xlsx') {
            return $this->xlsxResponse($query->get(), $filename, $headers, fn (EmailContact $contact): array => $this->listRow($contact));
        }

        return response()->streamDownload(function () use ($query, $headers): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($query->cursor() as $contact) {
                fputcsv($handle, $this->listRow($contact));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportCampaignRecipients(int $campaignId, string $type = 'all', string $format = 'csv')
    {
        $campaign = $this->ownedCampaign($campaignId);
        $type = $this->normalizeRunExportType($type);
        $format = $this->normalizeExportFormat($format);
        $headers = $this->runHeaders();
        $filename = sprintf('send-run-%s-%s.%s', $campaign->id, now()->format('Ymd_His'), $format);

        $query = $this->runRecipientsQuery($campaign, $type);

        if ($format === 'xlsx') {
            return $this->xlsxResponse($query->get(), $filename, $headers, fn (EmailLog $recipient): array => $this->runRow($recipient));
        }

        return response()->streamDownload(function () use ($query, $headers): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($query->cursor() as $recipient) {
                fputcsv($handle, $this->runRow($recipient));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function render()
    {
        $client = $this->clientProfile()->loadCount(['emailLists', 'emailCampaigns']);
        $brandIds = $this->activeBrandIds();
        $selectedList = $this->selectedList($client);
        $selectedCampaign = $this->selectedCampaign($client);
        $search = trim($this->search);

        $listOptions = EmailList::query()
            ->whereIn('company_id', $brandIds)
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get();

        $lists = EmailList::query()
            ->whereIn('company_id', $brandIds)
            ->with([
                'company:id,name',
                'latestCampaign' => fn ($query) => $query->select([
                    'email_campaigns.id',
                    'email_campaigns.list_id',
                    'email_campaigns.name',
                    'email_campaigns.from_address',
                    'email_campaigns.template_id',
                ]),
                'latestCampaign.template:id,title',
            ])
            ->when($selectedList, fn (Builder $query) => $query->whereKey($selectedList->id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(8, ['*'], 'listsPage');

        $lists->getCollection()->transform(function (EmailList $list): EmailList {
            $list->setAttribute(
                'source_label',
                trim((string) ($list->uploaded_file_name ?? '')) !== ''
                    ? (string) $list->uploaded_file_name
                    : 'Manual or contact selection'
            );
            $list->setAttribute('exportable_invalid_count', 0);

            return $list;
        });

        $campaignOptions = EmailCampaign::query()
            ->whereIn('client_id', $brandIds)
            ->whereIn('status', $this->visibleCampaignStatuses())
            ->select(['id', 'client_id', 'template_id', 'name', 'from_address'])
            ->with(['template:id,title'])
            ->latest('id')
            ->get();

        $campaigns = EmailCampaign::query()
            ->whereIn('client_id', $brandIds)
            ->whereIn('status', $this->visibleCampaignStatuses())
            ->with(['client:id,name,client_id', 'template:id,title', 'emailList:id,name'])
            ->withCount([
                'recipients as sent_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_SENT),
                'recipients as pending_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_PENDING),
                'recipients as failed_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_FAILED),
            ])
            ->when($selectedCampaign, fn (Builder $query) => $query->whereKey($selectedCampaign->id))
            ->latest()
            ->paginate(8, ['*'], 'campaignsPage');

        $logsQuery = EmailLog::query()
            ->whereHas('campaign', function (Builder $query) use ($brandIds, $selectedList, $selectedCampaign): void {
                $query->whereIn('client_id', $brandIds)
                    ->when($selectedList, fn (Builder $campaignQuery) => $campaignQuery->where('list_id', $selectedList->id))
                    ->when($selectedCampaign, fn (Builder $campaignQuery) => $campaignQuery->whereKey($selectedCampaign->id));
            })
            ->with(['campaign:id,client_id,name,from_address,template_id,list_id', 'campaign.client:id,name,client_id', 'campaign.template:id,title', 'campaign.emailList:id,name'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $nestedQuery) use ($search): void {
                    $nestedQuery
                        ->where('contact_name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('response', 'like', '%'.$search.'%');
                });
            });

        $this->applyHistoryStatusFilter($logsQuery, $this->statusFilter);

        $logs = $logsQuery->latest('id')->paginate(12, ['*'], 'logsPage');

        $summaryBase = EmailLog::query()
            ->whereHas('campaign', fn (Builder $query) => $query->whereIn('client_id', $brandIds));

        $summary = (clone $summaryBase)
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as sent_total', [EmailLog::STATUS_SENT])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? AND response IS NOT NULL AND response != ? THEN 1 ELSE 0 END), 0) as retry_total', [EmailLog::STATUS_PENDING, ''])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as failed_total', [EmailLog::STATUS_FAILED])
            ->first();

        return view('livewire.client.history', [
            'lists' => $lists,
            'listOptions' => $listOptions,
            'campaigns' => $campaigns,
            'campaignOptions' => $campaignOptions,
            'logs' => $logs,
            'selectedList' => $selectedList,
            'selectedCampaign' => $selectedCampaign,
            'summary' => [
                'sent' => (int) ($summary?->sent_total ?? 0),
                'retry' => (int) ($summary?->retry_total ?? 0),
                'failed' => (int) ($summary?->failed_total ?? 0),
                'lists' => EmailList::query()->whereIn('company_id', $brandIds)->count(),
                'runs' => EmailCampaign::query()
                    ->whereIn('client_id', $brandIds)
                    ->whereIn('status', $this->visibleCampaignStatuses())
                    ->count(),
            ],
            'statusOptions' => [
                '' => 'All statuses',
                'queued' => 'Queued',
                'retry' => 'Retry Later',
                EmailLog::STATUS_SENT => 'Sent',
                EmailLog::STATUS_FAILED => 'Failed',
            ],
        ]);
    }

    public function campaignLabel(?EmailCampaign $campaign): string
    {
        if (! $campaign) {
            return 'Campaign removed';
        }

        $name = trim((string) $campaign->name);

        return $name !== '' ? $name : 'Campaign #'.$campaign->id;
    }

    protected function applyHistoryStatusFilter(Builder $query, string $status): void
    {
        match ($status) {
            'queued' => $query->where('status', EmailLog::STATUS_PENDING)
                ->where(function (Builder $pendingQuery): void {
                    $pendingQuery->whereNull('response')
                        ->orWhere('response', '');
                }),
            'retry' => $query->where('status', EmailLog::STATUS_PENDING)
                ->whereNotNull('response')
                ->where('response', '!=', ''),
            EmailLog::STATUS_SENT => $query->where('status', EmailLog::STATUS_SENT),
            EmailLog::STATUS_FAILED => $query->where('status', EmailLog::STATUS_FAILED),
            default => null,
        };
    }

    protected function listContactsQuery(EmailList $list): Builder
    {
        return EmailContact::query()
            ->whereIn('company_id', $this->activeBrandIds())
            ->whereHas('emailLists', fn (Builder $query) => $query->whereKey($list->id))
            ->orderBy('id');
    }

    protected function runRecipientsQuery(EmailCampaign $campaign, string $type): Builder
    {
        return EmailLog::query()
            ->where('campaign_id', $campaign->id)
            ->with(['campaign:id,from_address'])
            ->when($type === 'sent', fn (Builder $query) => $query->where('status', EmailLog::STATUS_SENT))
            ->when($type === 'failed', fn (Builder $query) => $query->where('status', EmailLog::STATUS_FAILED))
            ->when($type === 'unsent', function (Builder $query): void {
                $query->where(function (Builder $recipientQuery): void {
                    $recipientQuery
                        ->where('status', EmailLog::STATUS_PENDING)
                        ->orWhere('status', EmailLog::STATUS_FAILED);
                });
            })
            ->orderBy('id');
    }

    protected function listHeaders(): array
    {
        return ['Name', 'Email', 'Created At', 'Updated At'];
    }

    protected function runHeaders(): array
    {
        return ['Name', 'Email', 'From Email', 'Status', 'Sent At', 'Last Attempt', 'Last Error', 'Created At', 'Updated At'];
    }

    protected function listRow(EmailContact $contact): array
    {
        return [
            $contact->name,
            $contact->email,
            optional($contact->created_at)->format('Y-m-d H:i:s'),
            optional($contact->updated_at)->format('Y-m-d H:i:s'),
        ];
    }

    protected function runRow(EmailLog $recipient): array
    {
        return [
            $recipient->name,
            $recipient->email,
            $recipient->campaign?->from_address ?: 'No sender recorded',
            $recipient->display_status_label,
            optional($recipient->sent_at)->format('Y-m-d H:i:s'),
            optional($recipient->last_attempt_at)->format('Y-m-d H:i:s'),
            $recipient->last_error,
            optional($recipient->created_at)->format('Y-m-d H:i:s'),
            optional($recipient->updated_at)->format('Y-m-d H:i:s'),
        ];
    }

    protected function xlsxResponse(iterable $rows, string $filename, array $headers, callable $rowResolver)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headers, null, 'A1');

        $rowNumber = 2;
        foreach ($rows as $row) {
            $sheet->fromArray($rowResolver($row), null, 'A'.$rowNumber);
            $rowNumber++;
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'eamil_export_');
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    protected function normalizeListExportType(string $type): string
    {
        return 'all';
    }

    protected function normalizeRunExportType(string $type): string
    {
        return in_array($type, ['sent', 'unsent', 'failed', 'all'], true) ? $type : 'all';
    }

    protected function normalizeExportFormat(string $format): string
    {
        return strtolower($format) === 'xlsx' ? 'xlsx' : 'csv';
    }

    protected function selectedList(Brand $client): ?EmailList
    {
        if ($this->listFilter === '') {
            return null;
        }

        return EmailList::query()
            ->whereIn('company_id', $this->activeBrandIds())
            ->find($this->listFilter);
    }

    protected function selectedCampaign(Brand $client): ?EmailCampaign
    {
        if ($this->campaignFilter === '') {
            return null;
        }

        return EmailCampaign::query()
            ->whereIn('client_id', $this->activeBrandIds())
            ->whereIn('status', $this->visibleCampaignStatuses())
            ->with(['client:id,name,client_id', 'template:id,title', 'emailList:id,name'])
            ->find($this->campaignFilter);
    }

    protected function visibleCampaignStatuses(): array
    {
        return [
            EmailCampaign::STATUS_QUEUED,
            EmailCampaign::STATUS_PROCESSING,
            EmailCampaign::STATUS_PAUSED,
            EmailCampaign::STATUS_COMPLETED,
            EmailCampaign::STATUS_COMPLETED_WITH_ERRORS,
            EmailCampaign::STATUS_FAILED,
        ];
    }

    protected function resetHistoryPages(): void
    {
        $this->resetPage('listsPage');
        $this->resetPage('campaignsPage');
        $this->resetPage('logsPage');
    }

    protected function ownedList(int $listId): EmailList
    {
        return EmailList::query()
            ->whereIn('company_id', $this->activeBrandIds())
            ->findOrFail($listId);
    }

    protected function ownedCampaign(int $campaignId): EmailCampaign
    {
        return EmailCampaign::query()
            ->whereIn('client_id', $this->activeBrandIds())
            ->whereIn('status', $this->visibleCampaignStatuses())
            ->findOrFail($campaignId);
    }

    protected function activeBrandIds()
    {
        return collect([(int) $this->clientProfile()->id]);
    }
}
