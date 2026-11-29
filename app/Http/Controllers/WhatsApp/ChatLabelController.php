<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\WhatsApp\SyncChatLabelsRequest;
use App\Http\Resources\WhatsApp\ChatResource;
use App\Services\WhatsApp\ChatService;
use App\Services\WhatsApp\LabelService;
use Illuminate\Http\JsonResponse;

class ChatLabelController extends Controller
{
    public function __construct(
        private readonly ChatService $chats,
        private readonly LabelService $labels,
    ) {}

    public function update(SyncChatLabelsRequest $request, string $device, string $chat): JsonResponse
    {
        $chatModel = $this->chats->resolveChat($request->user(), $device, $chat);

        /** @var array<int, int> $labelIds */
        $labelIds = array_map('intval', $request->validated('labels'));

        $chatModel = $this->labels->syncForChat($request->user(), $chatModel, $labelIds);

        return response()->json([
            'chat' => (new ChatResource($chatModel))->resolve(),
        ]);
    }
}
