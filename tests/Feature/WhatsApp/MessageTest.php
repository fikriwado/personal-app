<?php

use App\Enums\WhatsAppMessageStatus;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['whatsapp.base_url' => 'http://gowa.test']);
});

function messageChat(): WhatsAppChat
{
    $device = WhatsAppDevice::factory()->create();

    return WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
    ]);
}

test('sends a text message and stores it as sent', function () {
    $chat = messageChat();

    Http::fake([
        'http://gowa.test/send/message' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['message_id' => 'GOWA-1', 'status' => 'sent'],
        ]),
    ]);

    $this->postJson(route('app.whatsapp.messages.store', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]), ['body' => 'Halo dari Laravel'])
        ->assertCreated()
        ->assertJsonPath('message.body', 'Halo dari Laravel')
        ->assertJsonPath('message.is_outgoing', true)
        ->assertJsonPath('message.status', 'sent');

    $message = WhatsAppMessage::sole();

    expect($message->gowa_message_id)->toBe('GOWA-1')
        ->and($message->status)->toBe(WhatsAppMessageStatus::Sent)
        ->and($message->body)->toBe('Halo dari Laravel')
        ->and($chat->refresh()->last_message_preview)->toBe('Halo dari Laravel');

    Http::assertSent(fn ($request): bool => $request->url() === 'http://gowa.test/send/message'
        && $request['phone'] === $chat->jid
        && $request['message'] === 'Halo dari Laravel');
});

test('rejects an empty message body', function () {
    $chat = messageChat();

    Http::fake();

    $this->postJson(route('app.whatsapp.messages.store', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]), ['body' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('body');

    Http::assertNothingSent();
    expect(WhatsAppMessage::count())->toBe(0);
});

test('marks the message failed when gowa rejects the send', function () {
    $chat = messageChat();

    Http::fake([
        'http://gowa.test/send/message' => Http::response([
            'code' => 'INTERNAL_SERVER_ERROR',
            'message' => 'failed to send message',
        ], 500),
    ]);

    $this->postJson(route('app.whatsapp.messages.store', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]), ['body' => 'Halo'])->assertStatus(422);

    expect(WhatsAppMessage::sole()->status)->toBe(WhatsAppMessageStatus::Failed);
});

test('rejects sending when the device is not connected', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create();

    Http::fake();

    $this->postJson(route('app.whatsapp.messages.store', [
        'device' => $device->gowa_device_id,
        'chat' => $chat->jid,
    ]), ['body' => 'Halo'])->assertStatus(422);

    Http::assertNothingSent();
    expect(WhatsAppMessage::count())->toBe(0);
});

test('returns a 404 when sending to an unknown chat', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();

    Http::fake();

    $this->postJson(route('app.whatsapp.messages.store', [
        'device' => $device->gowa_device_id,
        'chat' => '628999999999@s.whatsapp.net',
    ]), ['body' => 'Halo'])->assertNotFound();
});
