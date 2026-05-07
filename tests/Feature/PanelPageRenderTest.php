<?php

namespace Tests\Feature;

use App\Livewire\Client\History;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PanelPageRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_client_can_render_core_pages(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $list = $client->emailLists()->firstOrFail();

        $dashboard = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])->get('/client/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSeeText('Brand Breakdown');
        $dashboard->assertSeeText('Per-brand totals');

        $lists = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])->get('/client/lists');
        $lists->assertOk();
        $lists->assertSeeText('Saved sending lists');
        $lists->assertSeeText('Open contacts');
        $lists->assertSeeText('Delete keeps contacts safe');

        $contacts = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])->get('/client/contacts');
        $contacts->assertOk();
        $contacts->assertSeeText('Contacts');
        $contacts->assertSeeText('Upload contacts');
        $contacts->assertSeeText('Create list');
        $contacts->assertSeeText('Select all filtered');

        $contactModal = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])->get('/client/contacts?modal=contact');
        $contactModal->assertOk();
        $contactModal->assertSeeText('Add data row');

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->get('/client/lists/create')
            ->assertRedirect(route('client.contacts'));

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->get('/client/lists/merge')
            ->assertRedirect(route('client.contacts'));

        $workspace = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])->get('/client/lists/'.$list->id.'/view');
        $workspace->assertOk();
        $workspace->assertSeeText('List members');
        $workspace->assertSeeText('Open contacts');

        $workspaceEdit = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])->get('/client/lists/'.$list->id.'/edit');
        $workspaceEdit->assertOk();
        $workspaceEdit->assertSeeText('Edit list membership');
        $workspaceEdit->assertSeeText('Remove from list');

        $templates = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])->get('/client/templates');
        $templates->assertOk();
        $templates->assertSeeText('Templates');
        $templates->assertSeeText('Template List');
        $templates->assertSeeText('Create template');
        $templates->assertSeeText('Open send center');
        $templates->assertSeeText('Product Launch');

        $campaigns = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])->get('/client/campaigns');
        $campaigns->assertOk();
        $campaigns->assertSeeText('Create campaign');
        $campaigns->assertSeeText('Completed Campaigns');
        $campaigns->assertSeeText('Product Launch');

        $history = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])->get('/client/history');
        $history->assertOk();
        $history->assertSeeText('Audience Exports');
        $history->assertSeeText('Campaign Exports');
        $history->assertSeeText('Recipient History');

        $settings = $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])->get('/client/settings');
        $settings->assertOk();
        $settings->assertSeeText('Settings');
        $settings->assertSeeText('Client Details');
        $settings->assertSeeText('Save details');
    }

    public function test_client_history_can_download_exports(): void
    {
        $this->seed();

        [$account, $client] = $this->seededAccountAndCompany();
        $list = $client->emailLists()->firstOrFail();
        $campaign = $client->emailCampaigns()->firstOrFail();

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id]);

        Livewire::test(History::class)
            ->call('exportListContacts', $list->id, 'all', 'csv')
            ->assertFileDownloaded();

        Livewire::test(History::class)
            ->call('exportCampaignRecipients', $campaign->id, 'all', 'csv')
            ->assertFileDownloaded();
    }

    public function test_authenticated_admin_can_render_core_pages(): void
    {
        $this->seed();

        $admin = Admin::query()->where('email', 'admin@admin.com')->firstOrFail();
        $account = Client::query()->where('email', 'email@client.com')->firstOrFail();

        $dashboard = $this->actingAs($admin, 'admin')->get('/admin/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSeeText('Recent Client Workspaces');
        $dashboard->assertSeeText('Account Breakdown');
        $dashboard->assertSeeText('Recent Campaigns');

        $clients = $this->actingAs($admin, 'admin')->get('/admin/clients');
        $clients->assertOk();
        $clients->assertSeeText('Client Workspace Filters');
        $clients->assertSeeText('Inspect workspace');
        $clients->assertSeeText('Workspace Stats');

        $clientWorkspace = $this->actingAs($admin, 'admin')->get('/admin/clients/'.$account->id);
        $clientWorkspace->assertOk();
        $clientWorkspace->assertSeeText('Client Details');
        $clientWorkspace->assertSeeText('Brand View');
        $clientWorkspace->assertSeeText('Contacts & Lists');

        $campaigns = $this->actingAs($admin, 'admin')->get('/admin/campaigns');
        $campaigns->assertOk();
        $campaigns->assertSeeText('Selected Campaign');
        $campaigns->assertSeeText('Campaign Filters');
        $campaigns->assertSeeText('Recipient Details');

        $billing = $this->actingAs($admin, 'admin')->get('/admin/billings');
        $billing->assertOk();
        $billing->assertSeeText('Billings');
        $billing->assertSeeText('Search billings');
        $billing->assertSeeText('Campaign credit usage');
    }

    private function seededAccountAndCompany(): array
    {
        $account = Client::query()->where('email', 'email@client.com')->firstOrFail();
        $company = Brand::query()->where('client_id', $account->id)->firstOrFail();

        return [$account, $company];
    }
}

