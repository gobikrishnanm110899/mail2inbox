<?php

use App\Livewire\Admin\Campaigns;
use App\Livewire\Admin\Billings;
use App\Livewire\Admin\Clients;
use App\Livewire\Admin\ClientWorkspace;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Enquiries;
use App\Livewire\Admin\PendingEmails;
use App\Livewire\Admin\Subscriptions;
use App\Livewire\Auth\AdminLogin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::middleware('guest:client,admin')->group(function () {
            Route::get('/login', AdminLogin::class)->name('login');
        });

        Route::middleware('auth:admin')->group(function () {
            Route::get('/dashboard', Dashboard::class)->name('dashboard');
            Route::get('/clients', Clients::class)->name('clients');
            Route::get('/enquiries', Enquiries::class)->name('enquiries');
            Route::get('/clients/{clientId}/credits', fn () => redirect()->route('admin.clients'))->whereNumber('clientId')->name('clients.credits');
            Route::get('/clients/{clientId}/billings', Billings::class)->whereNumber('clientId')->name('clients.billings');
            Route::get('/pending-emails', PendingEmails::class)->name('pending-emails');
            Route::get('/smtp', fn () => redirect()->route('admin.clients'))->name('smtp');
            Route::get('/clients/{clientId}', ClientWorkspace::class)->whereNumber('clientId')->name('clients.show');
            Route::get('/clients/{clientId}/smtp', fn (int $clientId) => redirect()->route('admin.clients.show', ['clientId' => $clientId]))->whereNumber('clientId')->name('clients.smtp');
            Route::get('/campaigns', Campaigns::class)->name('campaigns');
            Route::get('/billings', Billings::class)->name('billings');
            Route::get('/subscriptions', Subscriptions::class)->name('subscriptions');
        });
    });
