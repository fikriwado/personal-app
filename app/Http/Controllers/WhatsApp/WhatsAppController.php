<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Resources\WhatsApp\ChatResource;
use App\Http\Resources\WhatsApp\DeviceResource;
use App\Http\Resources\WhatsApp\MessageResource;
use App\Services\WhatsApp\ChatService;
use App\Services\WhatsApp\DeviceService;
use App\Services\WhatsApp\MessageService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class WhatsAppController extends Controller
{
    public function __construct(
        private readonly DeviceService $devices,
        private readonly ChatService $chats,
        private readonly MessageService $messages,
    ) {}

    public function index(): Response
    {
        return $this->render(device: null, chat: null);
    }

    public function device(string $device): Response
    {
        return $this->render(device: $device, chat: null);
    }

    public function chat(string $device, string $chat): Response
    {
        return $this->render(device: $device, chat: $chat);
    }

    public function sync(string $device, string $chat): JsonResponse
    {
        $chatModel = $this->chats->resolveChat($device, $chat);
        $deviceModel = $chatModel->device;

        $chats = $deviceModel === null
            ? collect()
            : $this->chats->storedChatsForDevice($deviceModel);

        return response()->json([
            'chat' => (new ChatResource($chatModel))->resolve(),
            'chats' => ChatResource::collection($chats)->resolve(),
            'messages' => MessageResource::collection($this->messages->recentMessages($chatModel))->resolve(),
        ]);
    }

    private function render(?string $device, ?string $chat): Response
    {
        $devices = $this->devices->devicesForIndex();
        $activeDevice = $device === null ? null : $devices->firstWhere('gowa_device_id', $device);

        $chats = collect();
        $messages = collect();
        $activeChat = null;
        $gatewayAvailable = true;

        if ($activeDevice !== null) {
            $chatSync = $this->chats->chatsForDevice($activeDevice);
            $chats = $chatSync['chats'];
            $gatewayAvailable = $chatSync['gateway_available'];

            if ($chat !== null) {
                $activeChat = $this->chats->resolveChat($activeDevice->gowa_device_id, $chat);
                $messageSync = $this->messages->messagesForChat($activeChat);
                $messages = $messageSync['messages'];
                $gatewayAvailable = $gatewayAvailable && $messageSync['gateway_available'];
            }
        }

        return Inertia::render('WhatsApp/Index', [
            'device' => $device,
            'chat' => $chat,
            'devices' => DeviceResource::collection($devices)->resolve(),
            'activeDevice' => $activeDevice === null ? null : (new DeviceResource($activeDevice))->resolve(),
            'chats' => ChatResource::collection($chats)->resolve(),
            'activeChat' => $activeChat === null ? null : (new ChatResource($activeChat))->resolve(),
            'messages' => MessageResource::collection($messages)->resolve(),
            'gatewayAvailable' => $gatewayAvailable,
        ]);
    }
}
