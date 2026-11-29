<?php

use App\Enums\WhatsAppDeviceStatus;
use App\Enums\WhatsAppMessageDirection;
use App\Enums\WhatsAppMessageStatus;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppWebhookEvent;

test('a device casts its status to an enum', function () {
    $device = WhatsAppDevice::factory()->create();

    expect($device->status)->toBe(WhatsAppDeviceStatus::Connected)
        ->and($device->isConnected())->toBeTrue();
});

test('a device can be created without a connection', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();

    expect($device->status)->toBe(WhatsAppDeviceStatus::Disconnected)
        ->and($device->phone_number)->toBeNull()
        ->and($device->isConnected())->toBeFalse();
});

test('a device has many chats', function () {
    $device = WhatsAppDevice::factory()->create();
    WhatsAppChat::factory()->count(2)->for($device, 'device')->create();

    expect($device->chats()->count())->toBe(2);
});

test('a chat belongs to a device and has many messages', function () {
    $chat = WhatsAppChat::factory()->group()->create();
    WhatsAppMessage::factory()->count(3)->for($chat, 'chat')->create();

    expect($chat->is_group)->toBeTrue()
        ->and($chat->device)->toBeInstanceOf(WhatsAppDevice::class)
        ->and($chat->messages()->count())->toBe(3);
});

test('a message casts direction and status to enums', function () {
    $message = WhatsAppMessage::factory()->outgoing()->create();

    expect($message->direction)->toBe(WhatsAppMessageDirection::Outgoing)
        ->and($message->status)->toBe(WhatsAppMessageStatus::Sent)
        ->and($message->isOutgoing())->toBeTrue();
});

test('a pending message has no gowa id yet', function () {
    $message = WhatsAppMessage::factory()->pending()->create();

    expect($message->gowa_message_id)->toBeNull()
        ->and($message->status)->toBe(WhatsAppMessageStatus::Pending);
});

test('a webhook event stores its payload as an array', function () {
    $event = WhatsAppWebhookEvent::factory()->create([
        'payload' => ['event' => 'message', 'payload' => ['id' => 'ABC']],
    ]);

    expect($event->payload)->toBeArray()
        ->and($event->payload['payload']['id'])->toBe('ABC')
        ->and($event->isProcessed())->toBeFalse();
});

test('deleting a device cascades to chats and messages', function () {
    $device = WhatsAppDevice::factory()->create();
    $chat = WhatsAppChat::factory()->for($device, 'device')->create();
    WhatsAppMessage::factory()->for($chat, 'chat')->create();

    $device->delete();

    expect(WhatsAppChat::count())->toBe(0)
        ->and(WhatsAppMessage::count())->toBe(0);
});
