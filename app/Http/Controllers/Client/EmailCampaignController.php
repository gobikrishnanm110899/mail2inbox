<?php

namespace App\Http\Controllers\Client;

use App\Models\Client;
use App\Models\EmailCampaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailCampaignController
{
    public function destroy(Request $request, EmailCampaign $campaign): RedirectResponse
    {
        $client = Client::activeCompanyFromSession();
        abort_unless($campaign->client_id === $client->id, 404);

        $redirectRoute = $this->redirectRoute($request);

        if (! $campaign->canDelete()) {
            return redirect()
                ->route($redirectRoute)
                ->with('error', 'Active send runs cannot be deleted. Stop or finish the run before deleting it.');
        }

        $deletedName = trim((string) $campaign->name);

        $campaign->delete();

        return redirect()
            ->route($redirectRoute)
            ->with(
                'success',
                $deletedName !== ''
                    ? sprintf('Send run "%s" deleted.', $deletedName)
                    : 'Send run deleted.'
            );
    }

    protected function redirectRoute(Request $request): string
    {
        $requestedRoute = (string) $request->input('redirect_route');

        return in_array($requestedRoute, [
            'client.campaigns',
            'client.campaigns.create',
        ], true)
            ? $requestedRoute
            : 'client.campaigns';
    }
}
