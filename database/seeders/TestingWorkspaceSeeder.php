<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailLog;
use App\Models\EmailList;
use App\Models\EmailTemplate;
use App\Models\Invoice;
use App\Models\MailSetting;
use App\Models\Plan;
use Illuminate\Database\Seeder;

class TestingWorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        $starterPlan = Plan::query()->where('name', 'Starter')->first();

        $account = Client::query()->updateOrCreate([
            'email' => 'email@client.com',
        ], [
            'name' => 'Sample Client',
            'phone' => '+1 555 0100',
            'password' => '12341234',
            'credits' => $starterPlan?->email_limit ?? 5000,
            'plan_id' => $starterPlan?->id,
            'timezone' => 'America/Los_Angeles',
            'status' => 'active',
            'notes' => 'Seeded demo account for automated tests.',
        ]);

        $company = Company::query()->updateOrCreate([
            'client_id' => $account->id,
            'email' => 'billing@northstar.example',
        ], [
            'credits' => $account->credits,
            'plan_id' => $account->plan_id,
            'name' => 'Northstar Studio',
            'contact_person' => 'Sample Client',
            'phone' => '+1 555 0199',
            'website' => 'https://northstar.example',
            'address' => '24 Mission Bay, San Francisco, CA',
            'pincode' => '94158',
            'gst_number' => '27AABCU9603R1ZX',
            'timezone' => 'America/Los_Angeles',
            'status' => 'active',
            'notes' => 'Seeded demo company for automated tests.',
        ]);

        MailSetting::query()->updateOrCreate([
            'client_id' => $company->id,
        ], [
            'driver' => 'log',
            'from_address' => 'campaigns@eamil.local',
            'from_name' => 'Eamil Demo',
            'config' => [
                'channel' => 'stack',
            ],
        ]);

        $contacts = [
            'amber@example.com' => EmailContact::query()->updateOrCreate([
                'company_id' => $company->id,
                'email' => 'amber@example.com',
            ], [
                'name' => 'Amber Lane',
                'extra_data' => ['category' => 'Product', 'city' => 'San Francisco'],
            ]),
            'david@example.com' => EmailContact::query()->updateOrCreate([
                'company_id' => $company->id,
                'email' => 'david@example.com',
            ], [
                'name' => 'David Stone',
                'extra_data' => ['category' => 'Sales', 'city' => 'Austin'],
            ]),
            'noah@example.com' => EmailContact::query()->updateOrCreate([
                'company_id' => $company->id,
                'email' => 'noah@example.com',
            ], [
                'name' => 'Noah Reed',
                'extra_data' => ['category' => 'Support', 'city' => 'Denver'],
            ]),
            'mia@example.com' => EmailContact::query()->updateOrCreate([
                'company_id' => $company->id,
                'email' => 'mia@example.com',
            ], [
                'name' => 'Mia Flores',
                'extra_data' => ['category' => 'VIP', 'city' => 'Seattle'],
            ]),
        ];

        $springList = EmailList::query()->updateOrCreate([
            'company_id' => $company->id,
            'name' => 'Spring Launch List',
        ]);
        $springList->contacts()->sync([
            $contacts['amber@example.com']->id,
            $contacts['david@example.com']->id,
            $contacts['noah@example.com']->id,
        ]);

        $vipList = EmailList::query()->updateOrCreate([
            'company_id' => $company->id,
            'name' => 'VIP Prospects',
        ]);
        $vipList->contacts()->sync([
            $contacts['amber@example.com']->id,
            $contacts['mia@example.com']->id,
        ]);

        $template = EmailTemplate::query()->updateOrCreate([
            'client_id' => $company->id,
            'title' => 'Product Launch',
        ], [
            'subject' => 'Your invite to the Eamil spring launch',
            'body' => '<p>Hello there,</p><p>We are rolling out a sharper way to send and track campaigns inside Eamil.</p><p>Reply to this message if you want an onboarding walkthrough.</p>',
            'from_name' => 'Northstar Studio',
            'from_address' => 'launch@northstar.example',
            'reply_to_name' => 'Support Team',
            'reply_to_address' => 'support@northstar.example',
            'batch_size' => 100,
        ]);

        $campaign = EmailCampaign::query()->updateOrCreate([
            'client_id' => $company->id,
            'template_id' => $template->id,
            'list_id' => $springList->id,
        ], [
            'name' => 'Product Launch Run',
            'status' => EmailCampaign::STATUS_COMPLETED,
            'total' => $springList->contacts()->count(),
            'sent' => $springList->contacts()->count(),
            'failed_count' => 0,
            'invalid_count' => 0,
            'batch_size' => 100,
            'last_started_at' => now()->subMinutes(5),
            'last_finished_at' => now()->subMinutes(2),
        ]);

        foreach ($springList->contacts as $contact) {
            $campaign->logs()->updateOrCreate([
                'email' => $contact->email,
            ], [
                'contact_name' => $contact->name,
                'status' => EmailLog::STATUS_SENT,
                'response' => 'Delivered using the log mail driver.',
                'attempt_count' => 1,
                'last_attempt_at' => now()->subMinutes(3),
                'sent_at' => now()->subMinutes(2),
                'queued_at' => now()->subMinutes(4),
            ]);
        }

        Invoice::query()->updateOrCreate([
            'client_id' => $company->id,
            'invoice_number' => 'INV-SEED-'.$company->id,
        ], [
            'amount' => $starterPlan?->price ?? 19,
            'status' => 'paid',
            'due_date' => now()->toDateString(),
            'paid_at' => now(),
        ]);
    }
}
