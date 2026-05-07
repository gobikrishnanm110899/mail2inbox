<?php

namespace App\Livewire\Admin;

use App\Mail\EmailVerificationMail;
use App\Models\BrandFromEmail;
use App\Traits\HasPagination;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Pending Emails | Eamil')]
class PendingEmails extends Component
{
    use HasPagination;

    public string $search = '';

    public function approveEmail(int $fromEmailId): void
    {
        $fromEmail = BrandFromEmail::query()
            ->where('is_approved', false)
            ->findOrFail($fromEmailId);

        $fromEmail->update(['is_approved' => true]);

        session()->flash('success', 'Sender email approved.');
    }

    /**
     * Resend verification email for a specific from-email (admin action).
     */
    public function resendVerification(int $fromEmailId): void
    {
        $fromEmail = BrandFromEmail::query()->findOrFail($fromEmailId);

        if ($fromEmail->is_verified) {
            session()->flash('success', 'This email is already verified.');

            return;
        }

        $fromEmail->generateVerificationToken();

        try {
            Mail::to($fromEmail->from_address)->send(new EmailVerificationMail($fromEmail));
            session()->flash('success', 'Verification email resent to ' . $fromEmail->from_address . '.');
        } catch (\Throwable $e) {
            session()->flash('error', 'Failed to send verification email. Please try again later.');
        }
    }

    public function render()
    {
        $pendingEmails = BrandFromEmail::query()
            ->with(['brand.account', 'brand.mailSetting'])
            ->where('is_approved', false)
            ->when($this->search !== '', function ($query): void {
                $like = '%'.$this->search.'%';

                $query->where(function ($nested) use ($like): void {
                    $nested->where('from_address', 'like', $like)
                        ->orWhereHas('brand', function ($brandQuery) use ($like): void {
                            $brandQuery->where('name', 'like', $like)
                                ->orWhere('email', 'like', $like)
                                ->orWhereHas('account', function ($clientQuery) use ($like): void {
                                    $clientQuery->where('name', 'like', $like)
                                        ->orWhere('email', 'like', $like)
                                        ->orWhere('organization', 'like', $like);
                                })
                                ->orWhereHas('mailSetting', function ($mailQuery) use ($like): void {
                                    $mailQuery->where('domain_name', 'like', $like)
                                        ->orWhere('from_address', 'like', $like);
                                });
                        });
                });
            })
            ->latest()
            ->paginate(15);

        $pendingApprovalCount = BrandFromEmail::query()->where('is_approved', false)->count();
        $pendingVerificationCount = BrandFromEmail::query()->whereNull('email_verified_at')->count();

        return view('livewire.admin.pending-emails', [
            'pendingEmails' => $pendingEmails,
            'pendingCount' => $pendingApprovalCount,
            'pendingVerificationCount' => $pendingVerificationCount,
        ]);
    }
}
