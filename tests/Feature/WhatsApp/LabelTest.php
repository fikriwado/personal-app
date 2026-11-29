<?php

use App\Enums\WhatsAppLabelColor;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppLabel;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function labelChat(): WhatsAppChat
{
    $device = WhatsAppDevice::factory()->create();

    return WhatsAppChat::factory()->for($device, 'device')->create([
        'jid' => '628123456789@s.whatsapp.net',
    ]);
}

test('creates a label', function () {
    $this->postJson(route('app.whatsapp.labels.store'), [
        'name' => 'Penting',
        'color' => 'red',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Penting')
        ->assertJsonPath('data.color', 'red')
        ->assertJsonPath('data.hex', WhatsAppLabelColor::Red->hex());

    $this->assertDatabaseHas('whatsapp_labels', ['name' => 'Penting', 'color' => 'red']);
});

test('rejects a duplicate label name', function () {
    WhatsAppLabel::factory()->create(['name' => 'Penting']);

    $this->postJson(route('app.whatsapp.labels.store'), [
        'name' => 'Penting',
        'color' => 'blue',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');
});

test('rejects an unknown label colour', function () {
    $this->postJson(route('app.whatsapp.labels.store'), [
        'name' => 'Penting',
        'color' => 'chartreuse',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('color');
});

test('updates and deletes a label', function () {
    $label = WhatsAppLabel::factory()->create(['name' => 'Lama', 'color' => 'slate']);

    $this->patchJson(route('app.whatsapp.labels.update', ['label' => $label->id]), [
        'name' => 'Baru',
        'color' => 'green',
    ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Baru')
        ->assertJsonPath('data.color', 'green');

    $this->deleteJson(route('app.whatsapp.labels.destroy', ['label' => $label->id]))
        ->assertNoContent();

    $this->assertDatabaseMissing('whatsapp_labels', ['id' => $label->id]);
});

test('assigns and removes labels on a chat', function () {
    $chat = labelChat();
    $first = WhatsAppLabel::factory()->create(['name' => 'Kerja']);
    $second = WhatsAppLabel::factory()->create(['name' => 'Keluarga']);

    $url = route('app.whatsapp.chat.labels', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]);

    $this->putJson($url, ['labels' => [$first->id, $second->id]])
        ->assertOk()
        ->assertJsonCount(2, 'chat.labels');

    $this->assertDatabaseCount('whatsapp_chat_label', 2);

    $this->putJson($url, ['labels' => [$second->id]])
        ->assertOk()
        ->assertJsonCount(1, 'chat.labels')
        ->assertJsonPath('chat.labels.0.id', $second->id);

    $this->assertDatabaseCount('whatsapp_chat_label', 1);
});

test('rejects labels that do not exist', function () {
    $chat = labelChat();

    $this->putJson(route('app.whatsapp.chat.labels', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]), ['labels' => [999]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('labels.0');
});

test('shares labels and the flags of every chat with the page', function () {
    $chat = labelChat();
    $label = WhatsAppLabel::factory()->create(['name' => 'Kerja']);

    $chat->labels()->attach($label);

    $this->get(route('app.whatsapp.device', ['device' => $chat->device->gowa_device_id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('labels', 1)
            ->where('labels.0.name', 'Kerja')
            ->where('chats.0.labels.0.id', $label->id));
});

test('seeds the default labels without duplicating them', function () {
    $this->seed(WhatsAppLabelSeeder::class);
    $this->seed(WhatsAppLabelSeeder::class);

    $labels = WhatsAppLabel::query()->orderBy('name')->get();

    expect($labels->pluck('name')->all())->toBe(['Biasa', 'Mendesak', 'Sedang'])
        ->and($labels->pluck('color')->all())->toBe([
            WhatsAppLabelColor::Blue,
            WhatsAppLabelColor::Red,
            WhatsAppLabelColor::Amber,
        ]);
});

test('the default label seeder keeps labels the user already changed', function () {
    WhatsAppLabel::factory()->create(['name' => 'Mendesak', 'color' => 'purple']);

    $this->seed(WhatsAppLabelSeeder::class);

    expect(WhatsAppLabel::query()->where('name', 'Mendesak')->first()?->color)->toBe(WhatsAppLabelColor::Purple)
        ->and(WhatsAppLabel::query()->count())->toBe(3);
});
