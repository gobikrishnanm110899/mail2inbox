<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Company;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailCampaignDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_delete_a_completed_campaign_and_its_logs(): void
    {
        [$account, $client] = $this->createWorkspace();
        $campaign = $this->createCampaign($client, EmailCampaign::STATUS_COMPLETED, 'Completed Run');

        EmailLog::query()->create([
            'campaign_id' => $campaign->id,
            'email' => 'done@example.com',
            'status' => EmailLog::STATUS_SENT,
        ]);

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->delete(route('client.campaigns.destroy', ['campaign' => $campaign->id]), [
                'redirect_route' => 'client.campaigns',
            ])
            ->assertRedirect(route('client.campaigns'));

        $this->assertDatabaseMissing('email_campaigns', ['id' => $campaign->id]);
        $this->assertDatabaseMissing('email_logs', ['campaign_id' => $campaign->id]);
    }

    public function test_client_cannot_delete_an_active_campaign(): void
    {
        [$account, $client] = $this->createWorkspace();
        $campaign = $this->createCampaign($client, EmailCampaign::STATUS_PROCESSING, 'Active Run');

        $this->actingAs($account, 'client')->withSession(['active_company_id' => $client->id])
            ->delete(route('client.campaigns.destroy', ['campaign' => $campaign->id]))
            ->assertRedirect(route('client.campaigns'));

        $this->assertDatabaseHas('email_campaigns', ['id' => $campaign->id]);
    }

    public function test_client_cannot_delete_another_clients_campaign(): void
    {
        [, $owner] = $this->createWorkspace();
        [$otherAccount, $otherClient] = $this->createWorkspace();
        $campaign = $this->createCampaign($owner, EmailCampaign::STATUS_COMPLETED, 'Other Client Run');

        $this->actingAs($otherAccount, 'client')->withSession(['active_company_id' => $otherClient->id])
            ->delete(route('client.campaigns.destroy', ['campaign' => $campaign->id]))
            ->assertNotFound();

        $this->assertDatabaseHas('email_campaigns', ['id' => $campaign->id]);
    }

    protected function createCampaign(Company $client, string $status, string $name): EmailCampaign
    {
        $template = $client->emailTemplates()->create([
            'title' => 'Delete Template',
            'subject' => 'Subject',
            'body' => '<p>Body</p>',
            'from_name' => null,
            'from_address' => null,
            'reply_to_name' => null,
            'reply_to_address' => null,
            'batch_size' => 100,
        ]);

        $list = $client->emailLists()->create([
            'name' => 'Delete List',
        ]);

        return $client->emailCampaigns()->create([
            'name' => $name,
            'template_id' => $template->id,
            'list_id' => $list->id,
            'status' => $status,
            'total' => 5,
            'sent' => $status === EmailCampaign::STATUS_COMPLETED ? 5 : 0,
            'failed_count' => 0,
            'invalid_count' => 0,
            'batch_size' => 100,
        ]);
    }

    private function createWorkspace(): array
    {
        $account = Client::factory()->create(['plan_id' => null]);
        $company = Company::factory()->create(['client_id' => $account->id, 'plan_id' => $account->plan_id, 'credits' => $account->credits]);

        return [$account, $company];
    }
}
