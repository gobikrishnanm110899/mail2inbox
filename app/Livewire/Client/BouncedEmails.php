<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\HasClientProfile;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Traits\HasPagination;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

#[Layout('layouts.client')]
#[Title('Bounced Emails | Eamil')]
class BouncedEmails extends Component
{
    use HasPagination;
    use HasClientProfile;

    public string $search = '';
    #[Url(as: 'campaign', history: true)]
    public string $campaignFilter = '';
    public array $expandedBounceIds = [];

    public function updatingSearch(): void
    {
        $this->resetPage('bouncedPage');
    }

    public function updatingCampaignFilter(): void
    {
        $this->resetPage('bouncedPage');
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'campaignFilter']);
        $this->resetPage('campaignsPage');
        $this->resetPage('bouncedPage');
    }

    public function showCampaign(int $campaignId): void
    {
        $this->campaignFilter = (string) $this->ownedBouncedCampaign($campaignId)->id;
        $this->resetPage('bouncedPage');
    }

    public function backToCampaigns(): void
    {
        $this->reset(['search', 'campaignFilter']);
        $this->expandedBounceIds = [];
        $this->resetPage('campaignsPage');
        $this->resetPage('bouncedPage');
    }

    public function toggleBounceDetails(int $bounceId): void
    {
        if (in_array($bounceId, $this->expandedBounceIds, true)) {
            $this->expandedBounceIds = array_values(array_filter(
                $this->expandedBounceIds,
                fn (int $id): bool => $id !== $bounceId
            ));

            return;
        }

        $this->expandedBounceIds[] = $bounceId;
        $this->expandedBounceIds = array_values(array_unique($this->expandedBounceIds));
    }

    public function exportBouncedEmails(?int $campaignId = null, string $format = 'csv')
    {
        $format = strtolower($format) === 'xlsx' ? 'xlsx' : 'csv';
        $campaign = $campaignId ? $this->ownedBouncedCampaign($campaignId) : null;
        $query = $this->bouncesBaseQuery($this->activeBrandIds(), $campaign?->id)
            ->orderByDesc('bounce_detected_at')
            ->orderByDesc('id');
        $headers = $this->exportHeaders();
        $filename = sprintf(
            'bounced-emails-%s-%s.%s',
            $campaign ? $campaign->id : 'all',
            now()->format('Ymd_His'),
            $format
        );

        if ($format === 'xlsx') {
            return $this->xlsxResponse($query->get(), $filename, $headers, fn (EmailLog $bounce): array => $this->exportRow($bounce));
        }

        return response()->streamDownload(function () use ($query, $headers): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($query->cursor() as $bounce) {
                fputcsv($handle, $this->exportRow($bounce));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function render()
    {
        $brandIds = $this->activeBrandIds();
        $search = trim($this->search);
        $selectedCampaign = $this->campaignFilter !== ''
            ? $this->ownedBouncedCampaign((int) $this->campaignFilter)
            : null;

        $campaignsQuery = EmailCampaign::query()
            ->whereIn('client_id', $brandIds)
            ->whereHas('recipients', fn (Builder $query) => $query->where('status', EmailLog::STATUS_BOUNCED))
            ->select(['id', 'client_id', 'name', 'list_id', 'template_id', 'from_address', 'status', 'last_started_at', 'last_finished_at'])
            ->with(['client:id,name,client_id', 'template:id,title', 'emailList:id,name'])
            ->withCount([
                'recipients as bounced_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_BOUNCED),
                'recipients as hard_bounced_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_BOUNCED)->where('bounce_type', 'hard'),
                'recipients as soft_bounced_recipients_count' => fn (Builder $query) => $query->where('status', EmailLog::STATUS_BOUNCED)->where('bounce_type', 'soft'),
            ])
            ->latest('id');

        $bouncesQuery = $this->bouncesBaseQuery($brandIds, $selectedCampaign?->id)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested
                        ->where('email', 'like', '%'.$search.'%')
                        ->orWhere('contact_name', 'like', '%'.$search.'%')
                        ->orWhere('bounce_reason', 'like', '%'.$search.'%')
                        ->orWhere('response', 'like', '%'.$search.'%');
                });
            });

        $summary = (clone $bouncesQuery)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN bounce_type = ? THEN 1 ELSE 0 END), 0) as hard_total', ['hard'])
            ->selectRaw('COALESCE(SUM(CASE WHEN bounce_type = ? THEN 1 ELSE 0 END), 0) as soft_total', ['soft'])
            ->first();

        $campaigns = $campaignsQuery->paginate(12, ['*'], 'campaignsPage');
        $campaigns->setCollection(
            $campaigns->getCollection()
                ->filter(fn (EmailCampaign $campaign): bool => (int) $campaign->bounced_recipients_count > 0)
                ->values()
        );

        return view('livewire.client.bounced-emails', [
            'campaigns' => $campaigns,
            'bounces' => $bouncesQuery
                ->orderByDesc('bounce_detected_at')
                ->orderByDesc('id')
                ->paginate(15, ['*'], 'bouncedPage'),
            'selectedCampaign' => $selectedCampaign,
            'summary' => [
                'total' => (int) ($summary?->total ?? 0),
                'hard' => (int) ($summary?->hard_total ?? 0),
                'soft' => (int) ($summary?->soft_total ?? 0),
            ],
        ]);
    }

    protected function bouncesBaseQuery($brandIds, ?int $campaignId = null): Builder
    {
        return EmailLog::query()
            ->where('status', EmailLog::STATUS_BOUNCED)
            ->whereHas('campaign', fn (Builder $query) => $query->whereIn('client_id', $brandIds))
            ->with([
                'campaign:id,client_id,name,from_address,template_id,list_id',
                'campaign.client:id,name,client_id',
                'campaign.template:id,title',
                'campaign.emailList:id,name',
            ])
            ->when($campaignId, fn (Builder $query) => $query->where('campaign_id', $campaignId));
    }

    protected function campaignLabel(?EmailCampaign $campaign): string
    {
        if (! $campaign) {
            return 'Campaign removed';
        }

        $name = trim((string) $campaign->name);

        return $name !== '' ? $name : 'Campaign #'.$campaign->id;
    }

    protected function activeBrandIds()
    {
        return collect([(int) $this->clientProfile()->id]);
    }

    protected function ownedBouncedCampaign(int $campaignId): EmailCampaign
    {
        return EmailCampaign::query()
            ->whereIn('client_id', $this->activeBrandIds())
            ->whereHas('recipients', fn (Builder $query) => $query->where('status', EmailLog::STATUS_BOUNCED))
            ->with(['client:id,name,client_id', 'template:id,title', 'emailList:id,name'])
            ->findOrFail($campaignId);
    }

    protected function exportHeaders(): array
    {
        return ['Bounced Email', 'Contact Name', 'Campaign', 'Template', 'List', 'Brand', 'From Email', 'Bounce Type', 'Reason', 'Diagnostic', 'Detected At'];
    }

    protected function exportRow(EmailLog $bounce): array
    {
        return [
            $bounce->email,
            $bounce->contact_name,
            $this->campaignLabel($bounce->campaign),
            $bounce->campaign?->template?->title ?? 'Template removed',
            $bounce->campaign?->emailList?->name ?? 'List removed',
            $bounce->campaign?->client?->name ?? '-',
            $bounce->campaign?->from_address ?: 'No sender recorded',
            $bounce->bounce_type ?: 'bounced',
            $bounce->bounce_reason ?: $bounce->response,
            $bounce->diagnostic_code,
            optional($bounce->bounce_detected_at)->format('Y-m-d H:i:s'),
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

        $tempPath = tempnam(sys_get_temp_dir(), 'bounced_export_');
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }
}
