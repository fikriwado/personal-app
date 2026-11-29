<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Jobs\WhatsApp\ProcessWebhookEvent;
use App\Services\WhatsApp\WebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __construct(private readonly WebhookService $service) {}

    public function __invoke(Request $request): JsonResponse
    {
        $result = $this->service->record($request->all());

        if ($result['duplicate']) {
            return response()->json(['status' => 'duplicate']);
        }

        ProcessWebhookEvent::dispatch($result['event']);

        return response()->json(['status' => 'accepted'], 202);
    }
}
