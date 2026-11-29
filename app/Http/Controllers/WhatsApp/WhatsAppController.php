<?php

namespace App\Http\Controllers\WhatsApp;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class WhatsAppController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('WhatsApp', [
            'device' => null,
            'chat' => null,
        ]);
    }

    public function device(string $device): Response
    {
        return Inertia::render('WhatsApp', [
            'device' => $device,
            'chat' => null,
        ]);
    }

    public function chat(string $device, string $chat): Response
    {
        return Inertia::render('WhatsApp', [
            'device' => $device,
            'chat' => $chat,
        ]);
    }
}
