<?php

use App\Services\WhatsApp\Exceptions\GowaAlreadyLoggedInException;
use App\Services\WhatsApp\Exceptions\GowaAuthenticationException;
use App\Services\WhatsApp\Exceptions\GowaRequestException;
use App\Services\WhatsApp\Exceptions\GowaUnavailableException;
use App\Services\WhatsApp\GowaClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

function gowaClient(?string $basicAuth = 'user:pass'): GowaClient
{
    return new GowaClient('http://gowa.test', $basicAuth, 5);
}

test('lists devices using basic auth', function () {
    Http::fake([
        'http://gowa.test/devices' => Http::response([
            'code' => 'SUCCESS',
            'message' => 'List devices',
            'results' => [['id' => 'pribadi', 'name' => 'Pribadi']],
        ]),
    ]);

    $devices = gowaClient()->devices();

    expect($devices)->toBe([['id' => 'pribadi', 'name' => 'Pribadi']]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://gowa.test/devices'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('user:pass')));
});

test('skips basic auth when credentials are empty', function () {
    Http::fake([
        'http://gowa.test/devices' => Http::response(['code' => 'SUCCESS', 'results' => []]),
    ]);

    gowaClient('')->devices();

    Http::assertSent(fn (Request $request): bool => ! $request->hasHeader('Authorization'));
});

test('reads the first credentials from a comma separated list', function () {
    Http::fake([
        'http://gowa.test/devices' => Http::response(['code' => 'SUCCESS', 'results' => []]),
    ]);

    gowaClient('first:secret,second:other')->devices();

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Basic '.base64_encode('first:secret')));
});

test('requests a login qr with the device header', function () {
    Http::fake([
        'http://gowa.test/app/login' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['qr_link' => 'http://gowa.test/qr.png', 'qr_duration' => 30],
        ]),
    ]);

    $result = gowaClient()->login('pribadi');

    expect($result['qr_duration'])->toBe(30);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://gowa.test/app/login'
        && $request->hasHeader('X-Device-Id', 'pribadi'));
});

test('requests a pairing code for a phone number', function () {
    Http::fake([
        'http://gowa.test/app/login-with-code*' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['pair_code' => 'ABCD-1234'],
        ]),
    ]);

    $result = gowaClient()->loginWithCode('pribadi', '628123456789');

    expect($result['pair_code'])->toBe('ABCD-1234');

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'phone=628123456789')
        && $request->hasHeader('X-Device-Id', 'pribadi'));
});

test('passes chat pagination and search params', function () {
    Http::fake([
        'http://gowa.test/chats*' => Http::response(['code' => 'SUCCESS', 'results' => []]),
    ]);

    gowaClient()->chats('pribadi', ['limit' => 25, 'search' => 'dewi']);

    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'limit=25')
        && str_contains($request->url(), 'search=dewi'));
});

test('encodes the chat jid when loading messages', function () {
    Http::fake([
        'http://gowa.test/chat/*' => Http::response(['code' => 'SUCCESS', 'results' => []]),
    ]);

    gowaClient()->messages('pribadi', '628123456789@s.whatsapp.net');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://gowa.test/chat/628123456789%40s.whatsapp.net/messages');
});

test('sends a text message', function () {
    Http::fake([
        'http://gowa.test/send/message' => Http::response([
            'code' => 'SUCCESS',
            'results' => ['message_id' => 'ABC', 'status' => 'sent'],
        ]),
    ]);

    $result = gowaClient()->sendMessage('pribadi', '628123456789@s.whatsapp.net', 'Halo');

    expect($result['message_id'])->toBe('ABC');

    Http::assertSent(fn (Request $request): bool => $request['phone'] === '628123456789@s.whatsapp.net'
        && $request['message'] === 'Halo'
        && $request->hasHeader('X-Device-Id', 'pribadi'));
});

test('logs out the device', function () {
    Http::fake([
        'http://gowa.test/app/logout' => Http::response(['code' => 'SUCCESS']),
    ]);

    gowaClient()->logout('pribadi');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://gowa.test/app/logout'
        && $request->hasHeader('X-Device-Id', 'pribadi'));
});

test('throws an authentication exception on 401', function () {
    Http::fake([
        'http://gowa.test/devices' => Http::response(['code' => 'AUTHENTICATION_ERROR', 'message' => 'unauthorized'], 401),
    ]);

    expect(fn () => gowaClient()->devices())->toThrow(GowaAuthenticationException::class);
});

test('throws an already logged in exception', function () {
    Http::fake([
        'http://gowa.test/app/login-with-code*' => Http::response([
            'code' => 'INTERNAL_SERVER_ERROR',
            'message' => 'you are already logged in.',
        ], 500),
    ]);

    expect(fn () => gowaClient()->loginWithCode('pribadi', '628123456789'))
        ->toThrow(GowaAlreadyLoggedInException::class);
});

test('throws a request exception with the gowa code', function () {
    Http::fake([
        'http://gowa.test/app/status' => Http::response([
            'code' => 'DEVICE_ID_REQUIRED',
            'message' => 'device_id is required',
        ], 400),
    ]);

    try {
        gowaClient()->status('pribadi');
    } catch (GowaRequestException $exception) {
        expect($exception->gowaCode)->toBe('DEVICE_ID_REQUIRED')
            ->and($exception->status)->toBe(400)
            ->and($exception->getMessage())->toBe('device_id is required');

        return;
    }

    $this->fail('Expected a GowaRequestException.');
});

test('throws an unavailable exception when the connection fails', function () {
    Http::fake(fn () => throw new ConnectionException('Connection timed out'));

    expect(fn () => gowaClient()->devices())->toThrow(GowaUnavailableException::class);
});
