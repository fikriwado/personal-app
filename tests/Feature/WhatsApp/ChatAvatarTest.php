<?php

use App\Models\User;
use App\Models\WhatsAppDevice;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    config(['whatsapp.base_url' => 'http://gowa.test', 'whatsapp.timeout' => 5]);
});

function avatarUrlFor(WhatsAppDevice $device, string $jid = '628123456789@s.whatsapp.net'): string
{
    return route('app.whatsapp.avatar', [
        'device' => $device->gowa_device_id,
        'jid' => $jid,
    ]);
}

function fakeAvatarGateway(): void
{
    Http::fake([
        'http://gowa.test/user/avatar*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['url' => 'https://pps.whatsapp.net/avatar.jpg', 'id' => '1', 'type' => 'image'],
        ]),
        'https://pps.whatsapp.net/*' => Http::response('fake-jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
    ]);
}

test('streams and caches a contact avatar', function () {
    $device = WhatsAppDevice::factory()->create();
    fakeAvatarGateway();

    $this->get(avatarUrlFor($device))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertSee('fake-jpeg-bytes');

    $this->get(avatarUrlFor($device))->assertOk();

    Http::assertSentCount(2);
});

test('caches non utf8 avatar bytes safely in the database store', function () {
    config(['cache.default' => 'database']);

    $device = WhatsAppDevice::factory()->create();
    $binary = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01";

    Http::fake([
        'http://gowa.test/user/avatar*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['url' => 'https://pps.whatsapp.net/avatar.jpg', 'id' => '1', 'type' => 'image'],
        ]),
        'https://pps.whatsapp.net/*' => Http::response($binary, 200, ['Content-Type' => 'image/jpeg']),
    ]);

    $first = $this->get(avatarUrlFor($device));

    $first->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    expect($first->getContent())->toBe($binary);

    $key = 'whatsapp:avatar:'.$device->gowa_device_id.':628123456789@s.whatsapp.net';
    $cached = Cache::get($key);

    expect($cached)->toBeArray()
        ->and($cached['content'])->toBe(base64_encode($binary))
        ->and($cached['content_type'])->toBe('image/jpeg');

    $stored = (string) DB::table('cache')->where('key', $key)->value('value');

    expect(mb_check_encoding($stored, 'UTF-8'))->toBeTrue();

    $second = $this->get(avatarUrlFor($device));

    $second->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    expect($second->getContent())->toBe($binary);

    Http::assertSentCount(2);
});

test('returns 404 when the contact has no avatar', function () {
    $device = WhatsAppDevice::factory()->create();

    Http::fake([
        'http://gowa.test/user/avatar*' => Http::response([
            'code' => 'AVATAR_NOT_SET',
            'message' => 'that user or group does not have a profile picture',
        ], 404),
    ]);

    $this->get(avatarUrlFor($device))->assertNotFound();
});

test('returns 404 when the contact hides the avatar', function () {
    $device = WhatsAppDevice::factory()->create();

    Http::fake([
        'http://gowa.test/user/avatar*' => Http::response([
            'code' => 'AVATAR_HIDDEN',
            'message' => 'the user has hidden their profile picture from you',
        ], 403),
    ]);

    $this->get(avatarUrlFor($device))->assertNotFound();
});

test('returns 404 without calling gowa when the device is disconnected', function () {
    $device = WhatsAppDevice::factory()->disconnected()->create();

    Http::fake();

    $this->get(avatarUrlFor($device))->assertNotFound();

    Http::assertNothingSent();
});

test('returns 404 for an unknown device', function () {
    Http::fake();

    $this->get(route('app.whatsapp.avatar', [
        'device' => 'missing-device',
        'jid' => '628123456789@s.whatsapp.net',
    ]))->assertNotFound();

    Http::assertNothingSent();
});

test('returns 404 when gowa is unavailable', function () {
    $device = WhatsAppDevice::factory()->create();

    Http::fake(fn () => throw new ConnectionException('Connection timed out'));

    $this->get(avatarUrlFor($device))->assertNotFound();
});

test('requires a jid query parameter', function () {
    $device = WhatsAppDevice::factory()->create();

    Http::fake();

    $this->getJson(route('app.whatsapp.avatar', ['device' => $device->gowa_device_id]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('jid');

    Http::assertNothingSent();
});
