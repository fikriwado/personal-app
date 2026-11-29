<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use App\Http\Resources\WhatsApp\DeviceResource;
use App\Services\WhatsApp\DeviceService;
use Inertia\Inertia;
use Inertia\Response;

class WhatsAppController extends Controller
{
    public function __construct(private readonly DeviceService $devices) {}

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

    private function render(?string $device, ?string $chat): Response
    {
        return Inertia::render('WhatsApp/Index', [
            'device' => $device,
            'chat' => $chat,
            'devices' => DeviceResource::collection($this->devices->devicesForIndex())->resolve(),
        ]);
    }
}
