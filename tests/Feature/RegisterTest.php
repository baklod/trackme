<?php

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the register page renders the registration form', function () {
    $response = $this->get('/register');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->component('Register'));
});

test('registration rejects an empty form', function () {
    $response = $this->from('/register')->post('/register', []);

    $response->assertInvalid([
        'username' => 'The username field is required.',
        'device_id' => 'The device id field is required.',
    ]);
    $this->assertGuest();
});

test('registration rejects a device id that is already taken', function () {
    $owner = User::factory()->create();
    $owner->devices()->create([
        'device_id' => 'ESP32-CAR-001',
        'name' => $owner->name,
        'api_token_hash' => hash('sha256', 'token'),
    ]);

    $response = $this->from('/register')->post('/register', [
        'username' => 'Ada',
        'device_id' => 'ESP32-CAR-001',
    ]);

    $response->assertInvalid([
        'device_id' => 'The device id has already been taken.',
    ]);
    $this->assertGuest();
    expect(User::query()->where('name', 'Ada')->exists())->toBeFalse();
});

test('registration creates a user and device and signs them in', function () {
    $response = $this->post('/register', [
        'username' => 'Ada',
        'device_id' => 'ESP32-CAR-002',
    ]);

    $user = User::query()->where('name', 'Ada')->first();
    $device = Device::query()->where('device_id', 'ESP32-CAR-002')->first();

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);

    expect($device)->not->toBeNull()
        ->and($device->user_id)->toBe($user->id)
        ->and($device->name)->toBe('Ada');

    $this->get('/dashboard')->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->where('auth.user.name', 'Ada')
        ->where('auth.deviceId', 'ESP32-CAR-002'));
});
