<?php

namespace App\Http\Controllers;

use App\Models\BrandFromEmail;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function verify(string $token)
    {
        $fromEmail = BrandFromEmail::query()
            ->where('verification_token', $token)
            ->first();

        if (! $fromEmail) {
            return response()->view('email-verified', [
                'status' => 'invalid',
                'message' => 'This verification link is invalid or has already been used.',
                'fromEmail' => null,
            ]);
        }

        if ($fromEmail->email_verified_at !== null) {
            return response()->view('email-verified', [
                'status' => 'already_verified',
                'message' => 'This email address has already been verified.',
                'fromEmail' => $fromEmail,
            ]);
        }

        $fromEmail->update([
            'email_verified_at' => now(),
            'verification_token' => null,
        ]);

        return response()->view('email-verified', [
            'status' => 'success',
            'message' => 'Your email address has been verified successfully!',
            'fromEmail' => $fromEmail,
        ]);
    }
}
