<?php

namespace Tests\Feature;

use App\Livewire\Auth\Register;
use App\Livewire\Auth\Login;
use App\Livewire\Admin\Clients;
use App\Jobs\SendClientPasswordResetOtp;
use App\Models\Client;
use App\Models\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Tests\TestCase;

class AuthPanelRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_login_page_is_available(): void
    {
        $this->get('/client/login')->assertOk();
    }

    public function test_admin_login_page_is_available(): void
    {
        $this->get('/admin/login')->assertOk();
    }

    public function test_guest_is_redirected_to_client_login_for_client_panel(): void
    {
        $this->get('/client/dashboard')->assertRedirect(route('client.login'));
    }

    public function test_guest_is_redirected_to_admin_login_for_admin_panel(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
    }

    public function test_register_creates_account_only_profile(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Account Holder')
            ->set('email', 'holder@example.test')
            ->set('phone', '555123')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('client.dashboard'));

        $account = Client::query()->where('email', 'holder@example.test')->firstOrFail();

        $this->assertSame('555123', $account->phone);
        $this->assertSame(0, Brand::query()->where('client_id', $account->id)->count());
    }

    public function test_account_without_brand_is_redirected_from_workspace_pages_to_brand_create(): void
    {
        $account = Client::factory()->create([
            'phone' => '555123',
        ]);

        $this->actingAs($account, 'client')
            ->get('/client/dashboard')
            ->assertOk()
            ->assertSeeText('Complete client details first');

        $this->actingAs($account, 'client')
            ->get('/client/contacts')
            ->assertRedirect(route('client.brands.create'));
    }

    public function test_admin_creates_client_without_password(): void
    {
        $this->seed();

        Livewire::test(Clients::class)
            ->call('openCreateClientModal')
            ->set('clientName', 'New Client')
            ->set('clientOrganization', 'New Org')
            ->set('clientEmail', 'new-client@example.test')
            ->set('clientPhone', '555123')
            ->set('clientAddress', 'Main street')
            ->call('saveClient')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('clients', [
            'email' => 'new-client@example.test',
            'password' => null,
        ]);
    }

    public function test_client_without_password_can_start_create_password_otp_from_login(): void
    {
        Bus::fake();

        Client::factory()->create([
            'email' => 'needs-password@example.test',
            'password' => null,
        ]);

        Livewire::test(Login::class)
            ->set('email', 'needs-password@example.test')
            ->assertSet('canCreatePassword', true)
            ->call('createPassword')
            ->assertRedirect(route('client.password.verify'));

        Bus::assertDispatchedSync(SendClientPasswordResetOtp::class);
        $this->assertSame('needs-password@example.test', session('client_password_reset_email'));
    }
}
