<?php

namespace App\Livewire\Front;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Features | Eamil')]
class Features extends Component
{
    public function render()
    {
        return view('livewire.front.features', [
            'features' => [
                ['title' => 'Multiple Brand Workspaces', 'description' => 'Create separate brands for different businesses, products, or sender identities under one client account.'],
                ['title' => 'Custom SMTP Sending', 'description' => 'Connect brand SMTP credentials and send from approved client email addresses and domains.'],
                ['title' => 'Dynamic Contact Lists', 'description' => 'Import CSV or Excel contacts, preserve useful fields, and build reusable campaign lists.'],
                ['title' => 'Template Builder', 'description' => 'Create reusable email templates with merge fields for personalized campaign content.'],
                ['title' => 'Campaign Scheduling', 'description' => 'Choose a brand, sender, template, audience list, and delivery time before sending small or large campaigns.'],
                ['title' => 'Large Credit Uploads', 'description' => 'Buy prepaid credit packs up to million-credit scale, track GST invoices, and review transaction history in the client panel.'],
            ],
        ]);
    }
}
