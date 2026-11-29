<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppDevice;
use App\Services\WhatsApp\Exceptions\GowaException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ChatAvatarService
{
    private const int FOUND_TTL_HOURS = 6;

    private const int MISSING_TTL_MINUTES = 30;

    public function __construct(private readonly GowaClient $client) {}

    /**
     * Cached avatar bytes for a chat, or null when there is nothing to show.
     *
     * Avatar bytes are binary and are stored in the cache as base64 so any
     * cache driver (including the database store with utf8mb4 columns) can
     * persist them safely. The raw bytes are returned to the caller.
     *
     * @return array{content: string, content_type: string}|null
     */
    public function forChat(WhatsAppDevice $device, string $chatJid): ?array
    {
        if (! $device->isConnected()) {
            return null;
        }

        $key = 'whatsapp:avatar:'.$device->gowa_device_id.':'.$chatJid;
        $cached = Cache::get($key);

        if (is_array($cached)) {
            if (isset($cached['missing'])) {
                return null;
            }

            return [
                'content' => base64_decode((string) ($cached['content'] ?? ''), true) ?: '',
                'content_type' => (string) ($cached['content_type'] ?? 'image/jpeg'),
            ];
        }

        try {
            $url = $this->client->avatarUrl($device->gowa_device_id, $chatJid);
        } catch (GowaException) {
            return null;
        }

        if ($url === null) {
            Cache::put($key, ['missing' => true], now()->addMinutes(self::MISSING_TTL_MINUTES));

            return null;
        }

        try {
            $response = Http::timeout((int) config('whatsapp.timeout', 15))->get($url);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $content = $response->body();
        $contentType = $response->header('Content-Type') ?: 'image/jpeg';

        Cache::put($key, [
            'content' => base64_encode($content),
            'content_type' => $contentType,
        ], now()->addHours(self::FOUND_TTL_HOURS));

        return [
            'content' => $content,
            'content_type' => $contentType,
        ];
    }
}
