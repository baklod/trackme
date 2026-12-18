<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $response = $this->get('/dashboard');

    $response->assertRedirect(route('login'));
});

test('the dashboard shows the latest device coordinates', function () {
    $user = User::factory()->create();
    $device = $user->devices()->create([
        'device_id' => 'ESP32-GPS-0001',
        'name' => $user->name,
        'api_token_hash' => hash('sha256', 'token'),
    ]);
    $device->locations()->create([
        'latitude' => 14.5995123,
        'longitude' => 120.9842195,
        'speed' => 12.34,
        'recorded_at' => '2026-12-03 02:00:00',
    ]);

    $response = $this->actingAs($user)
        ->withSession(['device_id' => 'ESP32-GPS-0001'])
        ->get('/dashboard');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->where('device.id', 'ESP32-GPS-0001')
        ->where('device.location.latitude', '14.5995123')
        ->where('device.location.longitude', '120.9842195')
        ->where('device.location.speed', '12.34')
        ->has('mapboxToken'));
});

test('the dashboard waits when the device has no location yet', function () {
    $user = User::factory()->create();
    $user->devices()->create([
        'device_id' => 'ESP32-GPS-0001',
        'name' => $user->name,
        'api_token_hash' => hash('sha256', 'token'),
    ]);

    $response = $this->actingAs($user)
        ->withSession(['device_id' => 'ESP32-GPS-0001'])
        ->get('/dashboard');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->where('device.location', null));
});
