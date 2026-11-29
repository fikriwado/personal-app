<?php

namespace App\Services\WhatsApp;

use App\Enums\WhatsAppMessageDirection;
use App\Enums\WhatsAppMessageStatus;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppMessage;
use App\Repositories\WhatsApp\ChatRepository;
use App\Repositories\WhatsApp\MessageRepository;
use App\Services\WhatsApp\Exceptions\GowaException;
use App\Services\WhatsApp\Exceptions\GowaRequestException;
use Illuminate\Database\Eloquent\Collection;

class MessageService
{
    public function __construct(
        private readonly GowaClient $client,
        private readonly MessageRepository $messages,
        private readonly ChatRepository $chats,
    ) {}

    /**
     * @return array{messages: Collection<int, WhatsAppMessage>, gateway_available: bool}
     */
    public function messagesForChat(WhatsAppChat $chat): array
    {
        $available = true;
        $device = $chat->device;

        if ($device !== null && $device->isConnected()) {
            try {
                $result = $this->client->messages($device->gowa_device_id, $chat->jid, ['limit' => 100]);
                $rows = $result['data'] ?? [];
                $this->messages->upsertFromGowa($chat, is_array($rows) ? $rows : []);
                $this->refreshPreview($chat);
            } catch (GowaException) {
                $available = false;
            }
        }

        return [
            'messages' => $this->messages->forChat($chat),
            'gateway_available' => $available,
        ];
    }

    public function send(WhatsAppChat $chat, string $body): WhatsAppMessage
    {
        $device = $chat->device;

        if ($device === null || ! $device->isConnected()) {
            throw new GowaRequestException('DEVICE_NOT_CONNECTED', 'Perangkat belum terhubung ke WhatsApp.', 422);
        }

        $message = $this->messages->create($chat, [
            'direction' => WhatsAppMessageDirection::Outgoing,
            'type' => 'text',
            'body' => $body,
            'status' => WhatsAppMessageStatus::Pending,
            'sent_at' => now(),
        ]);

        try {
            $result = $this->client->sendMessage($device->gowa_device_id, $chat->jid, $body);

            $message = $this->messages->update($message, [
                'gowa_message_id' => $result['message_id'] ?? null,
                'status' => WhatsAppMessageStatus::Sent,
                'sent_at' => now(),
            ]);
        } catch (GowaException $exception) {
            $this->messages->update($message, ['status' => WhatsAppMessageStatus::Failed]);

            throw $exception;
        }

        $this->chats->updatePreview($chat, $body, $message->sent_at);

        return $message;
    }

    private function refreshPreview(WhatsAppChat $chat): void
    {
        $latest = $this->messages->forChat($chat)->last();

        if ($latest === null) {
            return;
        }

        $this->chats->updatePreview($chat, $latest->body, $latest->sent_at);
    }

    public function findMessage(WhatsAppChat $chat, int $messageId): ?WhatsAppMessage
    {
        return $this->messages->findForChat($chat, $messageId);
    }

    /**
     * Download the media of a message through GOWA.
     *
     * @return array{content: string, content_type: string, filename: string, inline: bool}
     */
    public function media(WhatsAppMessage $message): array
    {
        $chat = $message->chat;
        $device = $chat?->device;
        $gowaMessageId = $message->gowa_message_id;

        if ($chat === null || $device === null || $gowaMessageId === null || ! $device->isConnected()) {
            throw new GowaRequestException('MEDIA_UNAVAILABLE', 'Media tidak tersedia untuk pesan ini.', 404);
        }

        $media = $this->client->downloadMedia($device->gowa_device_id, $chat->jid, $gowaMessageId);
        $asset = $this->client->download($media['file_url']);

        return [
            'content' => $asset['content'],
            'content_type' => $asset['content_type'],
            'filename' => $this->safeFilename(
                $media['filename'] ?? $message->media_filename ?? $media['media_type'] ?? 'media',
            ),
            'inline' => in_array($message->type, ['image', 'sticker', 'video', 'video_note', 'audio', 'ptt'], true),
        ];
    }

    private function safeFilename(string $filename): string
    {
        $clean = str_replace(['"', "\r", "\n"], '', basename($filename));

        return $clean !== '' ? $clean : 'media';
    }
}
