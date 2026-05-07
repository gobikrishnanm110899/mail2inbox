<?php

namespace App\Livewire\Front;

use App\Livewire\Client\Subscription;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Pricing | Eamil')]
class Pricing extends Component
{
    public function render()
    {
        return view('livewire.front.pricing', [
            'packages' => Subscription::creditPackages(),
            'gstRate' => Subscription::GST_RATE,
        ]);
    }
}
