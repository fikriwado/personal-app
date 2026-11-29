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
