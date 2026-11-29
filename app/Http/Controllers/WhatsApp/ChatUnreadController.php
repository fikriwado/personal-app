<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Resources\WhatsApp\ChatResource;
use App\Services\WhatsApp\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatUnreadController extends Controller
{
    public function __construct(private readonly ChatService $chats) {}

    public function __invoke(Request $request, string $device, string $chat): JsonResponse
    {
        $chatModel = $this->chats->resolveChat($request->user(), $device, $chat);
        $chatModel = $this->chats->markUnread($chatModel);

        return response()->json([
            'chat' => (new ChatResource($chatModel))->resolve(),
        ]);
    }
}
