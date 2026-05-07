<?php

namespace App\Http\Middleware;

use App\Models\Client;
use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureClientCompanyContext
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Client|null $account */
        $account = Auth::guard('client')->user();

        if (! $account) {
            return $next($request);
        }

        $accountId = $account->id;
        $activeCompanyId = (int) $request->session()->get('active_company_id', 0);
        $firstCompany = $this->accountCompaniesQuery($accountId)->orderBy('id')->first();

        $activeCompany = $this->accountCompaniesQuery($accountId)
            ->whereKey($activeCompanyId)
            ->first();

        if (! $activeCompany) {
            $activeCompany = $firstCompany ?: null;
        }

        if (! $firstCompany && ! $this->allowsMissingCompany($request)) {
            $this->storeAccountSession($request, $account, $accountId, null);

            return redirect()
                ->route('client.brands.create')
                ->with('error', 'Create at least one brand workspace before using this page.');
        }

        $this->storeAccountSession($request, $account, $accountId, $activeCompany);

        return $next($request);
    }

    protected function accountCompaniesQuery(int $accountId)
    {
        return Company::query()->where('client_id', $accountId);
    }

    protected function allowsMissingCompany(Request $request): bool
    {
        return $request->routeIs('client.dashboard')
            || $request->routeIs('client.brands')
            || $request->routeIs('client.brands.create');
    }

    protected function storeAccountSession(Request $request, Client $account, int $accountId, ?Company $activeCompany): void
    {
        $request->session()->put('client_account_id', $accountId);
        $request->session()->put('client_account_name', $account->name);
        $request->session()->put('client_account_email', $account->email);
        $request->session()->put('client_account_phone', $account->phone);
        $request->session()->put('active_company_id', $activeCompany?->id);
    }
}
