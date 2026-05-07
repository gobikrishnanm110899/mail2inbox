<?php

namespace Tests\Feature;

use App\Livewire\Admin\Enquiries;
use App\Livewire\Front\Enquiry;
use App\Models\Admin;
use App\Models\Enquiry as EnquiryModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EnquiryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_submit_enquiry(): void
    {
        Livewire::test(Enquiry::class)
            ->set('organisation_name', 'Acme Mail Co')
            ->set('contact_name', 'Asha Kumar')
            ->set('contact_email', 'asha@example.test')
            ->set('phone', '9876543210')
            ->set('message', 'We need a bulk email sending workspace.')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('enquiries', [
            'organisation_name' => 'Acme Mail Co',
            'contact_email' => 'asha@example.test',
            'status' => 'new',
        ]);
    }

    public function test_admin_can_view_and_mark_enquiry_contacted(): void
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
        ]);

        $enquiry = EnquiryModel::query()->create([
            'organisation_name' => 'Beta Organisation',
            'contact_email' => 'beta@example.test',
            'message' => 'Please contact us.',
        ]);

        $this->actingAs($admin, 'admin')
            ->get('/admin/enquiries')
            ->assertOk()
            ->assertSeeText('Beta Organisation')
            ->assertSeeText('beta@example.test');

        Livewire::actingAs($admin, 'admin')
            ->test(Enquiries::class)
            ->call('markContacted', $enquiry->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('enquiries', [
            'id' => $enquiry->id,
            'status' => 'contacted',
        ]);
    }
}
