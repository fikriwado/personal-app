<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Controllers\WhatsApp\Concerns\MapsGowaErrors;
use App\Http\Requests\WhatsApp\StoreMessageRequest;
use App\Http\Resources\WhatsApp\MessageResource;
use App\Services\WhatsApp\ChatService;
use App\Services\WhatsApp\Exceptions\GowaException;
use App\Services\WhatsApp\MessageService;
use Illuminate\Http\JsonResponse;

class MessageController extends Controller
{
    use MapsGowaErrors;

    public function __construct(
        private readonly ChatService $chats,
        private readonly MessageService $messages,
    ) {}

    public function store(StoreMessageRequest $request, string $device, string $chat): JsonResponse
    {
        $chatModel = $this->chats->resolveChat($device, $chat);

        try {
            $message = $this->messages->send($chatModel, $request->string('body')->toString());
        } catch (GowaException $exception) {
            return $this->gowaError($exception);
        }

        return response()->json([
            'message' => new MessageResource($message),
        ], 201);
    }
}
