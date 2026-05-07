<?php

namespace App\Livewire\Client\Forms;

use App\Models\Company;
use App\Services\CampaignService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Form;

class CampaignLaunchForm extends Form
{
    public string $campaignName = '';
    public $templateId = null;
    public string $fromAddress = '';
    public array $listIds = [];
    public int $launchBatchSize = CampaignService::SEND_BATCH_SIZE;
    public string $sendMode = 'manual';
    public string $scheduledDate = '';
    public string $scheduledTime = '';

    public function validateFor(Company $client): array
    {
        $validated = $this->validate($this->rulesFor($client));

        if (($validated['sendMode'] ?? 'manual') === 'scheduled') {
            $scheduledAt = $this->scheduledAt();

            if (! $scheduledAt || $scheduledAt->lte(now()->addMinute())) {
                throw ValidationException::withMessages([
                    'launchForm.scheduledTime' => 'Schedule time must be later than the current time.',
                ]);
            }
        }

        return $validated;
    }

    public function rulesFor(Company $client): array
    {
        return [
            'campaignName' => ['required', 'string', 'max:190'],
            'templateId' => [
                'required',
                Rule::exists('email_templates', 'id')->where(fn ($query) => $query->where('client_id', $client->id)),
            ],
            'fromAddress' => [
                'required',
                'email',
                Rule::exists('brand_from_emails', 'from_address')->where(function ($query) use ($client) {
                    $query->where('brand_id', $client->id)
                        ->where('is_approved', true);
                }),
            ],
            'listIds' => [
                'required',
                'array',
                'min:1',
            ],
            'listIds.*' => [
                'required',
                Rule::exists('lists', 'id')->where(fn ($query) => $query->where('company_id', $client->id)),
            ],
            'launchBatchSize' => ['required', 'integer', 'min:100', 'max:100'],
            'sendMode' => ['required', Rule::in(['manual', 'scheduled'])],
            'scheduledDate' => ['nullable', 'required_if:sendMode,scheduled', 'date_format:Y-m-d'],
            'scheduledTime' => ['nullable', 'required_if:sendMode,scheduled', 'date_format:H:i'],
        ];
    }

    public function scheduledAt(): ?Carbon
    {
        if ($this->sendMode !== 'scheduled' || blank($this->scheduledDate) || blank($this->scheduledTime)) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d H:i', $this->scheduledDate.' '.$this->scheduledTime, config('app.schedule_timezone', 'Asia/Kolkata'));
    }

    public function resetValues(): void
    {
        $this->campaignName = '';
        $this->templateId = null;
        $this->fromAddress = '';
        $this->listIds = [];
        $this->launchBatchSize = CampaignService::SEND_BATCH_SIZE;
        $this->sendMode = 'manual';
        $this->scheduledDate = '';
        $this->scheduledTime = '';
    }
}
