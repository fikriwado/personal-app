<?php

use App\Enums\WhatsAppMessageStatus;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Models\WhatsAppMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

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

test('sends a document attachment and stores its metadata', function () {
    $chat = messageChat();

    Http::fake([
        'http://gowa.test/send/file' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['message_id' => 'GOWA-FILE-1', 'status' => 'file success'],
        ]),
    ]);

    $this->postJson(route('app.whatsapp.messages.store', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]), [
        'body' => 'Laporan bulan ini',
        'file' => UploadedFile::fake()->create('laporan.pdf', 128, 'application/pdf'),
    ])
        ->assertCreated()
        ->assertJsonPath('message.type', 'document')
        ->assertJsonPath('message.media_filename', 'laporan.pdf')
        ->assertJsonPath('message.body', 'Laporan bulan ini')
        ->assertJsonPath('message.status', 'sent');

    $message = WhatsAppMessage::sole();

    expect($message->gowa_message_id)->toBe('GOWA-FILE-1')
        ->and($message->media_filename)->toBe('laporan.pdf')
        ->and($message->media_size)->toBeGreaterThan(0)
        ->and($chat->refresh()->last_message_preview)->toBe('Laporan bulan ini');

    Http::assertSent(fn ($request): bool => $request->url() === 'http://gowa.test/send/file'
        && $request->isMultipart());
});

test('sends an image attachment through the image endpoint', function () {
    $chat = messageChat();

    Http::fake([
        'http://gowa.test/send/image' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['message_id' => 'GOWA-IMG-1', 'status' => 'image success'],
        ]),
    ]);

    $this->postJson(route('app.whatsapp.messages.store', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]), [
        'file' => UploadedFile::fake()->image('foto.jpg'),
    ])
        ->assertCreated()
        ->assertJsonPath('message.type', 'image')
        ->assertJsonPath('message.media_filename', 'foto.jpg');

    expect($chat->refresh()->last_message_preview)->toBe('Gambar');

    Http::assertSent(fn ($request): bool => $request->url() === 'http://gowa.test/send/image');
});

test('rejects an upload larger than the limit', function () {
    $chat = messageChat();

    Http::fake();

    $this->postJson(route('app.whatsapp.messages.store', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]), [
        'file' => UploadedFile::fake()->create('besar.zip', 20000, 'application/zip'),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');

    Http::assertNothingSent();
    expect(WhatsAppMessage::count())->toBe(0);
});

test('sends multiple attachments as separate messages', function () {
    $chat = messageChat();

    Http::fake([
        'http://gowa.test/send/file' => Http::sequence()
            ->push(['code' => 'SUCCESS', 'results' => ['message_id' => 'GOWA-MULTI-1', 'status' => 'file success']])
            ->push(['code' => 'SUCCESS', 'results' => ['message_id' => 'GOWA-MULTI-2', 'status' => 'file success']]),
    ]);

    $uri = route('app.whatsapp.messages.store', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]);

    $this->postJson($uri, [
        'body' => 'Dokumen batch',
        'file' => UploadedFile::fake()->create('satu.pdf', 64, 'application/pdf'),
    ])->assertCreated();

    $this->postJson($uri, [
        'file' => UploadedFile::fake()->create('dua.pdf', 64, 'application/pdf'),
    ])->assertCreated();

    expect(WhatsAppMessage::count())->toBe(2)
        ->and(WhatsAppMessage::where('body', 'Dokumen batch')->count())->toBe(1)
        ->and($chat->refresh()->last_message_preview)->toBe('dua.pdf');
});

test('explains when php rejected the upload as too large', function () {
    $chat = messageChat();

    Http::fake();

    $path = (string) tempnam(sys_get_temp_dir(), 'wa-upload-');
    file_put_contents($path, 'x');

    $rejected = new UploadedFile($path, 'besar.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true);

    $this->postJson(route('app.whatsapp.messages.store', [
        'device' => $chat->device->gowa_device_id,
        'chat' => $chat->jid,
    ]), ['file' => $rejected])
        ->assertUnprocessable()
        ->assertJsonPath('errors.file.0', 'Lampiran gagal diunggah. Ukurannya mungkin melebihi batas server.');

    @unlink($path);

    Http::assertNothingSent();
    expect(WhatsAppMessage::count())->toBe(0);
});
