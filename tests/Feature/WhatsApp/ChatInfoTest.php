<?php

use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    config(['whatsapp.base_url' => 'http://gowa.test']);
});

function chatInfoChat(array $attributes = []): WhatsAppChat
{
    $device = WhatsAppDevice::factory()->create();

    return WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
        ...$attributes,
    ]);
}

test('returns contact details with shared media and documents', function () {
    $chat = chatInfoChat(['name' => 'Budi']);
    $deviceId = $chat->device->gowa_device_id;

    WhatsAppMessage::factory()->for($chat, 'chat')->image('foto.jpg')->create();
    WhatsAppMessage::factory()->for($chat, 'chat')->document('laporan.pdf')->create();
    WhatsAppMessage::factory()->for($chat, 'chat')->create(['type' => 'text', 'body' => 'halo']);
    WhatsAppMessage::factory()->for($chat, 'chat')->create(['type' => 'sticker', 'media_filename' => 'stiker.webp']);

    $this->getJson(route('app.whatsapp.chat.info', ['device' => $deviceId, 'chat' => $chat->jid]))
        ->assertOk()
        ->assertJsonPath('contact.name', 'Budi')
        ->assertJsonPath('contact.phone', '+628123456789')
        ->assertJsonPath('contact.is_group', false)
        ->assertJsonCount(1, 'media')
        ->assertJsonPath('media.0.type', 'image')
        ->assertJsonPath('media.0.media_filename', 'foto.jpg')
        ->assertJsonCount(1, 'documents')
        ->assertJsonPath('documents.0.type', 'document')
        ->assertJsonPath('documents.0.media_filename', 'laporan.pdf');
});

test('reports a group chat without a phone number', function () {
    $chat = chatInfoChat(['jid' => '120363000000000001@g.us', 'is_group' => true]);

    Http::fake([
        'http://gowa.test/group/participants*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['group_id' => $chat->jid, 'participants' => []],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.chat.info', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertJsonPath('contact.is_group', true)
        ->assertJsonPath('contact.phone', null)
        ->assertJsonCount(0, 'media')
        ->assertJsonCount(0, 'documents')
        ->assertJsonCount(0, 'participants');
});

test('orders shared media newest first', function () {
    $chat = chatInfoChat();

    WhatsAppMessage::factory()->for($chat, 'chat')->image('lama.jpg')->create(['sent_at' => now()->subDay()]);
    WhatsAppMessage::factory()->for($chat, 'chat')->image('baru.jpg')->create(['sent_at' => now()]);

    $this->getJson(route('app.whatsapp.chat.info', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertJsonPath('media.0.media_filename', 'baru.jpg')
        ->assertJsonPath('media.1.media_filename', 'lama.jpg');
});

test('returns not found for an unknown chat', function () {
    $chat = chatInfoChat();

    $this->getJson(route('app.whatsapp.chat.info', [
        'device' => $chat->device->gowa_device_id,
        'chat' => '628999999999@s.whatsapp.net',
    ]))->assertNotFound();
});

test('lists group members with phone numbers and admin flags', function () {
    $chat = chatInfoChat(['jid' => '120363000000000001@g.us', 'is_group' => true]);

    Http::fake([
        'http://gowa.test/group/participants*' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                'group_id' => $chat->jid,
                'name' => $chat->name,
                'participants' => [
                    [
                        'jid' => '628111111111@s.whatsapp.net',
                        'phone_number' => '628111111111',
                        'display_name' => 'Budi',
                        'is_admin' => true,
                        'is_super_admin' => false,
                    ],
                    [
                        'jid' => '628222222222@s.whatsapp.net',
                        'phone_number' => '628222222222',
                        'display_name' => '',
                        'is_admin' => false,
                        'is_super_admin' => false,
                    ],
                ],
            ],
        ]),
    ]);

    $this->getJson(route('app.whatsapp.chat.info', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertJsonCount(2, 'participants')
        ->assertJsonPath('participants.0.name', 'Budi')
        ->assertJsonPath('participants.0.phone', '+628111111111')
        ->assertJsonPath('participants.0.is_admin', true)
        ->assertJsonPath('participants.1.name', null)
        ->assertJsonPath('participants.1.phone', '+628222222222')
        ->assertJsonPath('participants.1.is_admin', false);

    Http::assertSent(fn ($request): bool => str_starts_with($request->url(), 'http://gowa.test/group/participants')
        && $request['group_id'] === $chat->jid);
});

test('falls back to an empty member list when the gateway rejects the request', function () {
    $chat = chatInfoChat(['jid' => '120363000000000001@g.us', 'is_group' => true]);

    Http::fake([
        'http://gowa.test/group/participants*' => Http::response([
            'code' => 'ERROR',
            'message' => 'group not found',
        ], 500),
    ]);

    $this->getJson(route('app.whatsapp.chat.info', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertJsonCount(0, 'participants');
});

test('caches group members so reopening the panel skips the gateway', function () {
    $chat = chatInfoChat(['jid' => '120363000000000001@g.us', 'is_group' => true]);

    Http::fake([
        'http://gowa.test/group/participants*' => Http::response([
            'code' => 'SUCCESS',
            'results' => [
                'participants' => [
                    ['jid' => '628111111111@s.whatsapp.net', 'phone_number' => '628111111111'],
                ],
            ],
        ]),
    ]);

    $url = route('app.whatsapp.chat.info', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]);

    $this->getJson($url)->assertOk()->assertJsonCount(1, 'participants');
    $this->getJson($url)->assertOk()->assertJsonCount(1, 'participants');

    Http::assertSentCount(1);

    expect($chat->refresh()->participants)->toHaveCount(1)
        ->and($chat->participants_synced_at)->not->toBeNull();
});

test('serves cached group members when the gateway is unavailable', function () {
    $chat = chatInfoChat(['jid' => '120363000000000001@g.us', 'is_group' => true]);

    $chat->update([
        'participants' => [
            ['jid' => '628111111111@s.whatsapp.net', 'phone' => '+628111111111', 'name' => 'Budi', 'is_admin' => true],
        ],
        'participants_synced_at' => now()->subHour(),
    ]);

    Http::fake(fn () => throw new ConnectionException('Connection timed out'));

    $this->getJson(route('app.whatsapp.chat.info', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'participants')
        ->assertJsonPath('participants.0.name', 'Budi');
});
