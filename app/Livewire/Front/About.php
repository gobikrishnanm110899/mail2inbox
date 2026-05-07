<?php

namespace App\Livewire\Front;

use App\Models\Client;
use App\Models\EmailCampaign;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('About | Eamil')]
class About extends Component
{
    public function render()
    {
        return view('livewire.front.about', [
            'stats' => [
                'clients' => Client::query()->count(),
                'campaigns' => EmailCampaign::query()->count(),
                'uptime' => '99.9%',
            ],
        ]);
    }
}
