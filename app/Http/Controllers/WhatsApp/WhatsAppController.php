<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Resources\WhatsApp\ChatResource;
use App\Http\Resources\WhatsApp\DeviceResource;
use App\Http\Resources\WhatsApp\MessageResource;
use App\Models\WhatsAppDevice;
use App\Services\WhatsApp\ChatService;
use App\Services\WhatsApp\DeviceService;
use App\Services\WhatsApp\MessageService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

    public function deviceSync(Request $request, string $device): JsonResponse
    {
        $deviceModel = $this->devices->findByGowaId($device);

        if ($deviceModel === null) {
            throw (new ModelNotFoundException)->setModel(WhatsAppDevice::class, [$device]);
        }

        $sync = $this->chats->chatsForDevice($deviceModel, $request->boolean('messages'));

        return response()->json([
            'chats' => ChatResource::collection($sync['chats'])->resolve(),
            'gateway_available' => $sync['gateway_available'],
        ]);
    }

    public function sync(Request $request, string $device, string $chat): JsonResponse
    {
        $chatModel = $this->chats->resolveChat($device, $chat);
        $deviceModel = $chatModel->device;
        $gatewayAvailable = true;

        if ($deviceModel !== null && $request->boolean('fresh')) {
            $gatewayAvailable = $this->messages->refreshFromGowa($chatModel);
            $chatSync = $this->chats->chatsForDevice($deviceModel, true);
            $gatewayAvailable = $chatSync['gateway_available'] && $gatewayAvailable;
        }

        // The open conversation is visible, so its unread badge clears.
        if ($chatModel->unread_count > 0) {
            $this->chats->markRead($chatModel);
        }

        $chats = $deviceModel === null
            ? collect()
            : $this->chats->storedChatsForDevice($deviceModel);

        return response()->json([
            'chat' => (new ChatResource($chatModel))->resolve(),
            'chats' => ChatResource::collection($chats)->resolve(),
            'messages' => MessageResource::collection($this->messages->recentMessages($chatModel))->resolve(),
            'gateway_available' => $gatewayAvailable,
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
            // Page loads read the stored chat list; polling keeps it warm. The
            // gateway is only called when nothing is stored yet.
            $chats = $this->chats->storedChatsForDevice($activeDevice);
            $gatewayAvailable = $activeDevice->isConnected();

            if ($chats->isEmpty()) {
                $chatSync = $this->chats->chatsForDevice($activeDevice);
                $chats = $chatSync['chats'];
                $gatewayAvailable = $chatSync['gateway_available'];
            }

            if ($chat !== null) {
                $activeChat = $this->chats->resolveChat($activeDevice->gowa_device_id, $chat);
                $messageSync = $this->messages->messagesForChat($activeChat);
                $messages = $messageSync['messages'];
                $gatewayAvailable = $gatewayAvailable && $messageSync['gateway_available'];

                // Opening a conversation marks it as read.
                $this->chats->markRead($activeChat);
                $chats = $this->chats->storedChatsForDevice($activeDevice);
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
