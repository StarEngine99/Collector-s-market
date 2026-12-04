<?php

namespace App\Http\Controllers;

use App\Services\SePayWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SePayWebhookController extends Controller
{
    public function __invoke(Request $request, SePayWebhookService $service): JsonResponse
    {
        $apiKey = (string) config('sepay.webhook_api_key', '');
        if ($apiKey === '') {
            return response()->json([
                'success' => false,
                'message' => 'Webhook authentication is not configured.',
            ], 503);
        }

        $authorization = (string) $request->header('Authorization', '');
        if (! preg_match('/^Apikey\s+(.+)$/iD', $authorization, $matches)
            || ! hash_equals($apiKey, trim($matches[1]))) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized.',
            ], 401);
        }

        $payload = $request->all();
        $validator = Validator::make($payload, [
            'id' => ['required', 'integer', 'min:1'],
            'accountNumber' => ['required', 'string', 'max:30'],
            'transferType' => ['required', 'in:in,out'],
            'transferAmount' => ['required', 'integer', 'min:1'],
            'content' => ['nullable', 'string', 'max:5000'],
            'code' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook payload.',
                'errors' => $validator->errors(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'result' => $service->process($payload),
        ]);
    }
}
