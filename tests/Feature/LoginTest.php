<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the home page renders the login screen', function () {
    $response = $this->get('/');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Login')
        ->where('auth.user', null));
});

test('login rejects an empty device id', function () {
    $response = $this->from('/')->post('/login', []);

    $response->assertInvalid([
        'device_id' => 'The device id field is required.',
    ]);
    $this->assertGuest();
});

test('login rejects an unknown device id', function () {
    $response = $this->from('/')->post('/login', [
        'device_id' => 'missing-device',
    ]);

    $response->assertInvalid([
        'device_id' => 'No device is registered with this ID.',
    ]);
    $this->assertGuest();
});

test('login signs in the owner of a registered device', function () {
    $user = User::factory()->create();
    $user->devices()->create([
        'device_id' => 'ESP32-CAR-001',
        'name' => $user->name,
        'api_token_hash' => hash('sha256', 'token'),
    ]);

    $response = $this->post('/login', [
        'device_id' => 'ESP32-CAR-001',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);

    $this->get('/dashboard')->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->where('auth.user.name', $user->name)
        ->where('auth.deviceId', 'ESP32-CAR-001')
        ->where('device.location', null));
});

test('logout ends the signed-in session', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});
