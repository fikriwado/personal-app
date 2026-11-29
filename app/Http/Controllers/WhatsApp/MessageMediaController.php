<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Services\WhatsApp\ChatService;
use App\Services\WhatsApp\Exceptions\GowaException;
use App\Services\WhatsApp\MessageService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MessageMediaController extends Controller
{
    public function __construct(
        private readonly ChatService $chats,
        private readonly MessageService $messages,
    ) {}

    public function __invoke(Request $request, string $device, string $chat, int $message): Response
    {
        $chatModel = $this->chats->resolveChat($request->user(), $device, $chat);
        $messageModel = $this->messages->findMessage($chatModel, $message);

        abort_if($messageModel === null, 404);

        try {
            $media = $this->messages->media($messageModel);
        } catch (GowaException) {
            abort(404, 'Media tidak tersedia.');
        }

        return response($media['content'])
            ->header('Content-Type', $media['content_type'])
            ->header(
                'Content-Disposition',
                ($media['inline'] ? 'inline' : 'attachment').'; filename="'.$media['filename'].'"',
            )
            ->header('Cache-Control', 'private, max-age=86400');
    }
}
