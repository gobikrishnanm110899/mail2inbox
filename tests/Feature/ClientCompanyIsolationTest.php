<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Brand;
use App\Models\EmailCampaign;
use App\Models\EmailContact;
use App\Models\EmailLog;
use App\Models\Invoice;
use App\Models\UnsubscribeLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientCompanyIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_pages_follow_the_selected_company_context(): void
    {
        $account = Client::factory()->create([
            'plan_id' => null,
            'email' => 'account-owner@example.test',
        ]);

        $accountBrand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'name' => 'Alpha Context Brand',
            'email' => 'alpha-brand@example.test',
        ]);

        $selectedBrand = Brand::factory()->create([
            'client_id' => $account->id,
            'plan_id' => $account->plan_id,
            'credits' => $account->credits,
            'name' => 'Beta Context Brand',
            'email' => 'beta-brand@example.test',
        ]);

        $alphaList = $accountBrand->emailLists()->create(['name' => 'Alpha Only List']);
        $betaList = $selectedBrand->emailLists()->create(['name' => 'Beta Only List']);

        $alphaContact = EmailContact::query()->create([
            'company_id' => $accountBrand->id,
            'name' => 'Alpha Only Contact',
            'email' => 'alpha-only@example.test',
            'extra_data' => [],
        ]);
        $betaContact = EmailContact::query()->create([
            'company_id' => $selectedBrand->id,
            'name' => 'Beta Only Contact',
            'email' => 'beta-only@example.test',
            'extra_data' => [],
        ]);
        $alphaList->contacts()->attach($alphaContact->id);
        $betaList->contacts()->attach($betaContact->id);

        $alphaTemplate = $accountBrand->emailTemplates()->create([
            'title' => 'Alpha Only Template',
            'subject' => 'Alpha subject',
            'body' => '<p>Alpha body</p>',
        ]);
        $betaTemplate = $selectedBrand->emailTemplates()->create([
            'title' => 'Beta Only Template',
            'subject' => 'Beta subject',
            'body' => '<p>Beta body</p>',
        ]);

        $alphaCampaign = $accountBrand->emailCampaigns()->create([
            'name' => 'Alpha Only Campaign',
            'template_id' => $alphaTemplate->id,
            'list_id' => $alphaList->id,
            'status' => EmailCampaign::STATUS_COMPLETED,
            'total' => 1,
            'sent' => 1,
            'failed_count' => 0,
            'invalid_count' => 0,
        ]);
        $betaCampaign = $selectedBrand->emailCampaigns()->create([
            'name' => 'Beta Only Campaign',
            'template_id' => $betaTemplate->id,
            'list_id' => $betaList->id,
            'status' => EmailCampaign::STATUS_COMPLETED,
            'total' => 1,
            'sent' => 1,
            'failed_count' => 0,
            'invalid_count' => 0,
        ]);

        EmailLog::query()->create([
            'campaign_id' => $alphaCampaign->id,
            'email' => 'alpha-history@example.test',
            'contact_name' => 'Alpha History Recipient',
            'status' => EmailLog::STATUS_SENT,
        ]);
        EmailLog::query()->create([
            'campaign_id' => $betaCampaign->id,
            'email' => 'beta-history@example.test',
            'contact_name' => 'Beta History Recipient',
            'status' => EmailLog::STATUS_SENT,
        ]);

        Invoice::query()->create([
            'client_id' => $accountBrand->id,
            'invoice_number' => 'ALPHA-INV-001',
            'amount' => 10,
            'status' => 'pending',
            'due_date' => now()->addDay(),
        ]);
        Invoice::query()->create([
            'client_id' => $selectedBrand->id,
            'invoice_number' => 'BETA-INV-001',
            'amount' => 10,
            'status' => 'pending',
            'due_date' => now()->addDay(),
        ]);

        UnsubscribeLog::query()->create([
            'company_id' => $accountBrand->id,
            'email' => 'alpha-unsub@example.test',
            'unsubscribed_at' => now(),
        ]);
        UnsubscribeLog::query()->create([
            'company_id' => $selectedBrand->id,
            'email' => 'beta-unsub@example.test',
            'unsubscribed_at' => now(),
        ]);

        foreach ([
            '/client/dashboard',
            '/client/lists',
            '/client/contacts',
            '/client/templates',
            '/client/campaigns',
            '/client/history',
            '/client/unsubscribed',
            '/client/billings',
        ] as $uri) {
            $response = $this
                ->actingAs($account, 'client')
                ->withSession(['active_company_id' => $selectedBrand->id])
                ->get($uri);

            $response->assertOk();
            $response->assertSeeText('Beta', false);
            $response->assertSeeText('account-owner@example.test', false);
            $response->assertDontSeeText('Alpha Only List', false);
            $response->assertDontSeeText('Alpha Only Contact', false);
            $response->assertDontSeeText('Alpha Only Template', false);
            $response->assertDontSeeText('Alpha Only Campaign', false);
            $response->assertDontSeeText('alpha-history@example.test', false);
            $response->assertDontSeeText('ALPHA-INV-001', false);
            $response->assertDontSeeText('alpha-unsub@example.test', false);
        }
    }
}
