<?php

namespace App\Livewire\Front;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('How It Works | Eamil')]
class HowItWorks extends Component
{
    public function render()
    {
        return view('livewire.front.how-it-works', [
            'steps' => [
                [
                    'title' => 'Create brands',
                    'description' => 'Clients can create multiple brand workspaces for different businesses, products, or sender identities.',
                ],
                [
                    'title' => 'Connect custom SMTP',
                    'description' => 'Each brand can use its own SMTP credentials, domain, and approved from email addresses.',
                ],
                [
                    'title' => 'Send from own domain',
                    'description' => 'Campaigns are sent using the client brand email and domain instead of a shared generic sender.',
                ],
                [
                    'title' => 'Build dynamic lists',
                    'description' => 'Clients can import CSV or Excel contacts, create reusable lists, and keep contact fields organized.',
                ],
                [
                    'title' => 'Design templates',
                    'description' => 'Reusable email templates can be created with merge fields for contact name, email, and campaign content.',
                ],
                [
                    'title' => 'Create campaigns',
                    'description' => 'Clients select a brand, sender email, template, and audience list before starting a campaign.',
                ],
                [
                    'title' => 'Schedule delivery',
                    'description' => 'Campaigns can be sent immediately or scheduled for a later date and time, including larger sending missions.',
                ],
                [
                    'title' => 'Upload credits and track history',
                    'description' => 'The client panel records credit purchases up to million-credit scale, campaign progress, credit usage, invoices, and delivery history.',
                ],
            ],
        ]);
    }
}
