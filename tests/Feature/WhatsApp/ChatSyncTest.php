<?php

use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Http;

test('returns chats and recent messages without calling gowa', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        'last_message_preview' => 'Halo',
    ]);
    WhatsAppMessage::factory()->for($chat, 'chat')->create(['body' => 'Halo']);

    Http::fake();

    $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertJsonPath('chat.jid', $chat->jid)
        ->assertJsonPath('chats.0.jid', $chat->jid)
        ->assertJsonPath('messages.0.body', 'Halo');

    Http::assertNothingSent();
});

test('returns only the latest messages', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create();

    foreach (range(1, 60) as $index) {
        WhatsAppMessage::factory()->for($chat, 'chat')->create(['body' => 'Pesan '.$index]);
    }

    $response = $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]))->assertOk();

    expect($response->json('messages'))->toHaveCount(50)
        ->and($response->json('messages.0.body'))->toBe('Pesan 11')
        ->and($response->json('messages.49.body'))->toBe('Pesan 60');
});

test('returns a 404 when the chat is unknown', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();

    $this->getJson(route('app.whatsapp.sync', [
        'device' => $device->gowa_device_id,
        'chat' => '628999999999@s.whatsapp.net',
    ]))->assertNotFound();
});
