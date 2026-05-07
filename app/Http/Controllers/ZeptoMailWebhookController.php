<?php

namespace App\Http\Controllers;

use App\Services\BounceDetectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ZeptoMailWebhookController extends Controller
{
    public function __invoke(Request $request, BounceDetectionService $bounceDetectionService): JsonResponse
    {
        $result = $bounceDetectionService->recordZeptoMailWebhook($request->all());

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
