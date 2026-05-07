<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\ClientForgotPassword;
use App\Livewire\Auth\ClientResetPassword;
use App\Livewire\Auth\ClientVerifyPasswordOtp;
use App\Http\Controllers\Client\EmailCampaignController;
use App\Http\Controllers\Client\EmailListController;
use App\Livewire\Client\CampaignLauncher;
use App\Livewire\Client\CampaignManager;
use App\Livewire\Client\CampaignSender;
use App\Livewire\Client\BrandManager;
use App\Livewire\Client\Billings;
use App\Livewire\Client\BouncedEmails;
use App\Livewire\Client\Dashboard;
use App\Livewire\Client\EmailContactManager;
use App\Livewire\Client\EmailListManager;
use App\Livewire\Client\EmailListWorkspace;
use App\Livewire\Client\History;
use App\Livewire\Client\Settings;
use App\Livewire\Client\Subscription;
use App\Livewire\Client\TemplateEditor;
use App\Livewire\Client\TemplateManager;
use App\Livewire\Client\UnsubscribedEmails;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('client')
    ->name('client.')
    ->group(function () {
        Route::middleware('guest:client,admin')->group(function () {
            Route::get('/login', Login::class)->name('login');
            Route::get('/forgot-password', ClientForgotPassword::class)->name('password.request');
            Route::get('/forgot-password/verify', ClientVerifyPasswordOtp::class)->name('password.verify');
            Route::get('/reset-password', ClientResetPassword::class)->name('password.reset');
        });

        Route::middleware(['auth:client', 'client.company'])->group(function () {
            Route::get('/brands', BrandManager::class)
                ->name('brands');
            Route::get('/brands/create', BrandManager::class)
                ->defaults('mode', 'create')
                ->name('brands.create');
            Route::post('/brands/switch/{brand}', function (int $brand, Request $request) {
                $account = $request->user('client');
                abort_unless($account, 403);

                $brandModel = Brand::query()
                    ->where('client_id', $account->id)
                    ->findOrFail($brand);

                $request->session()->put('active_company_id', $brandModel->id);
                $request->session()->flash('success', 'Workspace switched to '.$brandModel->name.'.');

                return redirect()->back();
            })
                ->whereNumber('brand')
                ->name('brands.switch');
            Route::get('/brands/{brand}', BrandManager::class)
                ->whereNumber('brand')
                ->defaults('mode', 'show')
                ->name('brands.show');
            Route::get('/brands/{brand}/edit', BrandManager::class)
                ->whereNumber('brand')
                ->defaults('mode', 'edit')
                ->name('brands.edit');
            Route::get('/dashboard', Dashboard::class)->name('dashboard');
            Route::get('/billings', Billings::class)->name('billings');
            Route::get('/subscription', Subscription::class)->name('subscription');
            Route::get('/settings', Settings::class)->name('settings');
            Route::get('/lists', EmailListManager::class)->name('lists');
            Route::delete('/lists/{list}', [EmailListController::class, 'destroy'])
                ->whereNumber('list')
                ->name('lists.destroy');
            Route::delete('/lists/{list}/contacts/{contact}', [EmailListController::class, 'removeMember'])
                ->whereNumber('list')
                ->whereNumber('contact')
                ->name('lists.members.destroy');
            Route::post('/lists/{list}/contacts/save', [EmailListController::class, 'saveMembers'])
                ->whereNumber('list')
                ->name('lists.members.save');
            Route::get('/contacts', EmailContactManager::class)->name('contacts');
            Route::get('/contacts/create', EmailContactManager::class)->name('contacts.create');
            Route::get('/contacts/invalid', EmailContactManager::class)->name('contacts.invalid');
            Route::get('/contacts/invalid/{contact}/edit', EmailContactManager::class)
                ->whereNumber('contact')
                ->name('contacts.invalid.edit');
            Route::get('/lists/create', fn () => redirect()->route('client.contacts'))->name('lists.create');
            Route::get('/lists/merge', fn () => redirect()->route('client.contacts'))->name('lists.merge');
            Route::get('/lists/{list}/{mode}', EmailListWorkspace::class)
                ->whereNumber('list')
                ->whereIn('mode', ['view', 'edit'])
                ->name('lists.workspace');
            Route::get('/campaigns', CampaignManager::class)->name('campaigns');
            Route::get('/campaigns/create', CampaignLauncher::class)
                ->name('campaigns.create');
            Route::get('/campaigns/{campaign}/edit', CampaignLauncher::class)
                ->whereNumber('campaign')
                ->name('campaigns.edit');
            Route::delete('/campaigns/{campaign}', [EmailCampaignController::class, 'destroy'])
                ->whereNumber('campaign')
                ->name('campaigns.destroy');
            Route::get('/campaigns/{campaign}', CampaignSender::class)
                ->whereNumber('campaign')
                ->name('campaigns.show');
            Route::get('/bounced-emails', BouncedEmails::class)->name('bounced-emails');
            Route::get('/templates', TemplateManager::class)->name('templates');
            Route::get('/templates/create', TemplateEditor::class)->name('templates.create');
            Route::get('/templates/{template}/edit', TemplateEditor::class)
                ->whereNumber('template')
                ->name('templates.edit');
            Route::post('/templates/images', [\App\Http\Controllers\Client\TemplateImageController::class, 'store'])->name('templates.images.store');
            Route::get('/history', History::class)->name('history');
            Route::get('/unsubscribed', UnsubscribedEmails::class)->name('unsubscribed');
        });
    });

