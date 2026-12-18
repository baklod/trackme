<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected to the login page when naming a device', function () {
    $response = $this->patch('/device', [
        'name' => 'Kitchen tracker',
    ]);

    $response->assertRedirect(route('login'));
});

test('guests are redirected to the login page when editing a device name', function () {
    $response = $this->get(route('device.edit'));

    $response->assertRedirect(route('login'));
});

test('the signed-in user can open the device name edit page', function () {
    $user = User::factory()->create();
    $user->devices()->create([
        'device_id' => 'ESP32-GPS-0001',
        'name' => 'Motorcycle',
        'api_token_hash' => hash('sha256', 'token'),
    ]);

    $response = $this->actingAs($user)
        ->withSession(['device_id' => 'ESP32-GPS-0001'])
        ->get(route('device.edit'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Device/Edit')
        ->where('device.id', 'ESP32-GPS-0001')
        ->where('device.name', 'Motorcycle'));
});

test('a user cannot open the device name edit page for another user device', function () {
    $owner = User::factory()->create();
    $owner->devices()->create([
        'device_id' => 'ESP32-GPS-0001',
        'name' => 'Owner tracker',
        'api_token_hash' => hash('sha256', 'token'),
    ]);
    $other = User::factory()->create();

    $response = $this->actingAs($other)
        ->withSession(['device_id' => 'ESP32-GPS-0001'])
        ->get(route('device.edit'));

    $response->assertNotFound();
});

test('the signed-in user can name their device', function () {
    $user = User::factory()->create();
    $device = $user->devices()->create([
        'device_id' => 'ESP32-GPS-0001',
        'name' => $user->name,
        'api_token_hash' => hash('sha256', 'token'),
    ]);

    $response = $this->actingAs($user)
        ->withSession(['device_id' => 'ESP32-GPS-0001'])
        ->patch('/device', [
            'name' => 'Kitchen tracker',
        ]);

    $response->assertRedirect(route('dashboard'));
    expect($device->fresh()->name)->toBe('Kitchen tracker');
});

test('a device name is required', function () {
    $user = User::factory()->create();
    $user->devices()->create([
        'device_id' => 'ESP32-GPS-0001',
        'name' => $user->name,
        'api_token_hash' => hash('sha256', 'token'),
    ]);

    $response = $this->actingAs($user)
        ->withSession(['device_id' => 'ESP32-GPS-0001'])
        ->from('/dashboard')
        ->patch('/device', [
            'name' => '',
        ]);

    $response->assertRedirect('/dashboard');
    $response->assertSessionHasErrors([
        'name' => 'The name field is required.',
    ]);
});

test('another user cannot rename a device they do not own', function () {
    $owner = User::factory()->create();
    $device = $owner->devices()->create([
        'device_id' => 'ESP32-GPS-0001',
        'name' => 'Owner tracker',
        'api_token_hash' => hash('sha256', 'token'),
    ]);
    $other = User::factory()->create();

    $response = $this->actingAs($other)
        ->withSession(['device_id' => 'ESP32-GPS-0001'])
        ->patch('/device', [
            'name' => 'Stolen name',
        ]);

    $response->assertNotFound();
    expect($device->fresh()->name)->toBe('Owner tracker');
});
