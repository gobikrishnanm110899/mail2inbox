<?php

namespace App\Livewire\Front;

use App\Models\Client;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Livewire\Client\Subscription;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Home | Eamil')]
class Home extends Component
{
    public function render()
    {
        return view('livewire.front.home', [
            'packages' => Subscription::creditPackages(),
            'gstRate' => Subscription::GST_RATE,
            'metrics' => [
                'active_clients' => Client::query()->where('status', 'active')->count(),
                'campaigns' => EmailCampaign::query()->count(),
                'emails_sent' => EmailLog::query()->where('status', 'sent')->count(),
            ],
            'workflowSteps' => [
                ['title' => 'Admin reviews enquiry', 'description' => 'New organisations send an enquiry first, then the admin team reviews the requirement before onboarding.'],
                ['title' => 'Client workspace starts', 'description' => 'The approved client receives access to a panel for brands, contacts, templates, campaigns, credits, and history.'],
                ['title' => 'Brands and senders are configured', 'description' => 'Each client can create multiple brands and connect brand-specific sender emails, domains, and SMTP credentials.'],
                ['title' => 'Lists and templates are prepared', 'description' => 'Contacts can be imported from CSV or Excel, grouped into dynamic lists, and paired with reusable templates.'],
                ['title' => 'Campaigns are sent or scheduled', 'description' => 'Clients choose the brand, sender, template, list, and delivery time, then Eamil tracks progress and credit usage.'],
            ],
        ]);
    }
}
