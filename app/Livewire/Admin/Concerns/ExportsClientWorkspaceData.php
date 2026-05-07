<?php

namespace App\Livewire\Admin\Concerns;

use App\Models\EmailCampaign;
use App\Models\EmailLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

trait ExportsClientWorkspaceData
{
    public function exportCampaign(int $campaignId, string $scope = 'all', string $format = 'xlsx')
    {
        $client = $this->client();
        $campaign = EmailCampaign::query()
            ->whereIn('client_id', $this->workspaceCompanyIds($client))
            ->with(['client:id,name,email', 'template:id,title', 'emailList:id,name'])
            ->findOrFail($campaignId);

        $format = $this->normalizeExportFormat($format);
        $scope = $this->normalizeCampaignExportScope($scope);
        $filename = sprintf(
            '%s-%s-%s.%s',
            Str::slug($campaign->name ?: 'run-'.$campaign->id) ?: 'campaign',
            $scope,
            now()->format('Ymd_His'),
            $format
        );
        $headers = $this->historyExportHeaders();
        $query = $this->campaignExportLogsQuery($campaign, $scope);

        if ($format === 'xlsx') {
            return $this->xlsxResponse($query->get(), $filename, $headers, fn (EmailLog $log): array => $this->historyExportRow($log));
        }

        return response()->streamDownload(function () use ($query, $headers): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            foreach ($query->cursor() as $log) {
                fputcsv($handle, $this->historyExportRow($log));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function campaignExportLogsQuery(EmailCampaign $campaign, string $scope): Builder
    {
        $query = EmailLog::query()
            ->where('campaign_id', $campaign->id)
            ->with(['campaign:id,client_id,name,from_address,template_id,list_id,status', 'campaign.client:id,name,email', 'campaign.template:id,title', 'campaign.emailList:id,name']);

        return match ($scope) {
            'sent' => $query->where('status', EmailLog::STATUS_SENT)->latest('id'),
            'unsent' => $query->where('status', EmailLog::STATUS_PENDING)->latest('id'),
            'failed' => $query->where('status', EmailLog::STATUS_FAILED)->latest('id'),
            'bounced' => $query->where('status', EmailLog::STATUS_BOUNCED)->latest('id'),
            default => $query->latest('id'),
        };
    }

    protected function historyExportHeaders(): array
    {
        return [
            'Company',
            'Recipient Name',
            'Recipient Email',
            'Run',
            'From Email',
            'Template',
            'List',
            'Status',
            'Queued At',
            'Sent At',
            'Last Attempt At',
            'Response',
        ];
    }

    protected function historyExportRow(EmailLog $log): array
    {
        return [
            $log->campaign?->client?->company_name ?: $log->campaign?->client?->name,
            $log->name,
            $log->email,
            $log->campaign?->name ?: ($log->campaign ? 'Run #'.$log->campaign->id : 'Campaign removed'),
            $log->campaign?->from_address ?: 'No sender recorded',
            $log->campaign?->template?->title ?? 'Template removed',
            $log->campaign?->emailList?->name ?? 'List removed',
            $log->display_status_label,
            optional($log->queued_at)->format('Y-m-d H:i:s'),
            optional($log->sent_at)->format('Y-m-d H:i:s'),
            optional($log->last_attempt_at)->format('Y-m-d H:i:s'),
            $log->last_error ?: $log->response,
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

        $tempPath = tempnam(sys_get_temp_dir(), 'eamil_admin_export_');
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    protected function normalizeExportFormat(string $format): string
    {
        return strtolower($format) === 'csv' ? 'csv' : 'xlsx';
    }

    protected function normalizeCampaignExportScope(string $scope): string
    {
        return in_array($scope, ['all', 'sent', 'unsent', 'failed', 'bounced'], true) ? $scope : 'all';
    }
}
