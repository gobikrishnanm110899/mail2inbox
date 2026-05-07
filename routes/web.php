<?php

use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\EmailProviderWebhookController;
use App\Http\Controllers\ZeptoMailWebhookController;
use App\Livewire\Auth\Logout;
use App\Livewire\Auth\Register;
use App\Livewire\Front\About;
use App\Livewire\Front\Contact;
use App\Livewire\Front\Enquiry;
use App\Livewire\Front\Features;
use App\Livewire\Front\HowItWorks;
use App\Livewire\Front\Home;
use App\Livewire\Front\Pricing;
use App\Livewire\Unsubscribe;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');
Route::get('/about', About::class)->name('about');
Route::get('/features', Features::class)->name('features');
Route::get('/how-it-works', HowItWorks::class)->name('how-it-works');
Route::get('/pricing', Pricing::class)->name('pricing');
Route::get('/contact', Contact::class)->name('contact');
Route::get('/enquiry', Enquiry::class)->name('enquiry');
Route::get('/unsubscribe/{token}', Unsubscribe::class)->name('unsubscribe');

Route::get('/email/verify/{token}', [EmailVerificationController::class, 'verify'])->name('email.verify');
Route::post('/webhooks/zeptomail', ZeptoMailWebhookController::class)->name('webhooks.zeptomail');
Route::post('/webhooks/email-provider/{provider}', EmailProviderWebhookController::class)->name('webhooks.email-provider');

Route::middleware('guest:client,admin')->group(function () {
    Route::redirect('/login', '/client/login')->name('login');
    Route::get('/register', Register::class)->name('register');
});

Route::middleware('auth:client,admin')->group(function () {
    Route::get('/logout', Logout::class)->name('logout');
});
