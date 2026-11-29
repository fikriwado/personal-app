<?php

use Inertia\Testing\AssertableInertia as Assert;

test('renders the login page at the root url', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Login'));
});

test('renders the register page', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Register'));
});

test('renders the forgot password page', function () {
    $this->get(route('forgot-password'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('ForgotPassword'));
});

test('renders the dashboard page', function () {
    $this->get(route('app.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Dashboard'));
});

test('renders the whatsapp page', function () {
    $this->get(route('app.whatsapp'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('WhatsApp')->where('device', null)->where('chat', null));
});

test('renders the whatsapp device page', function () {
    $this->get(route('app.whatsapp.device', ['device' => 'pribadi']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('WhatsApp')->where('device', 'pribadi')->where('chat', null));
});

test('renders the whatsapp chat page', function () {
    $this->get(route('app.whatsapp.chat', ['device' => 'pribadi', 'chat' => 'dewi-lestari']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('WhatsApp')->where('device', 'pribadi')->where('chat', 'dewi-lestari'));
});
