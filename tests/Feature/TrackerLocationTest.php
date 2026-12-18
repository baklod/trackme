<?php

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a tracker upload without a token returns 401', function () {
    $response = $this->postJson('/api/tracker/location', [
        'device_id' => 'ESP32-GPS-0001',
        'latitude' => 14.5995123,
        'longitude' => 120.9842195,
        'speed' => 12.34,
    ]);

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Missing device token.',
    ]);
});

test('a tracker upload with the wrong token returns 401', function () {
    $user = User::factory()->create();
    $user->devices()->create([
        'device_id' => 'ESP32-GPS-0001',
        'name' => 'ESP32 GPS',
        'api_token_hash' => hash('sha256', 'expected-token'),
    ]);

    $response = $this->postJson('/api/tracker/location', [
        'device_id' => 'ESP32-GPS-0001',
        'latitude' => 14.5995123,
        'longitude' => 120.9842195,
        'speed' => 12.34,
    ], [
        'Authorization' => 'Bearer wrong-token',
    ]);

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Invalid device credentials.',
    ]);
});

test('a tracker upload stores the location the sketch sends', function () {
    $token = 'tracker-token';
    $user = User::factory()->create();
    $user->devices()->create([
        'device_id' => 'ESP32-GPS-0001',
        'name' => 'ESP32 GPS',
        'api_token_hash' => hash('sha256', $token),
    ]);

    $response = $this->postJson('/api/tracker/location', [
        'device_id' => 'ESP32-GPS-0001',
        'latitude' => 14.5995123,
        'longitude' => 120.9842195,
        'speed' => 12.34,
    ], [
        'Authorization' => 'Bearer '.$token,
        'Content-Type' => 'application/json',
    ]);

    $response->assertOk();
    $response->assertJson([
        'success' => true,
        'message' => 'Location received successfully.',
    ]);

    $device = Device::query()->where('device_id', 'ESP32-GPS-0001')->first();
    $location = $device->locations()->first();

    expect((float) $location->latitude)->toEqual(14.5995123)
        ->and((float) $location->longitude)->toEqual(120.9842195)
        ->and((float) $location->speed)->toEqual(12.34)
        ->and($device->fresh()->last_seen_at)->not->toBeNull();
});
