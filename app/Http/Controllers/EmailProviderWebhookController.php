<?php

namespace App\Http\Controllers;

use App\Services\BounceDetectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailProviderWebhookController extends Controller
{
    public function __invoke(string $provider, Request $request, BounceDetectionService $bounceDetectionService): JsonResponse
    {
        $result = $bounceDetectionService->recordProviderWebhook($provider, $request->all());

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
