<?php

use App\Models\Device;
use Illuminate\Support\Str;

it('records a ping', function () {
    $device = Device::factory()->create();

    $this->postJson("/api/devices/{$device->uuid}/ping", ['battery_percent' => 85])
        ->assertCreated()
        ->assertExactJson(['status' => 'ok']);

    $this->assertDatabaseHas('pings', [
        'device_id' => $device->id,
        'battery_percent' => 85,
    ]);
});

it('rejects an invalid battery_percent', function (array $payload) {
    $device = Device::factory()->create();

    $this->postJson("/api/devices/{$device->uuid}/ping", $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('battery_percent');

    $this->assertDatabaseCount('pings', 0);
})->with([
    'missing' => [[]],
    'below zero' => [['battery_percent' => -1]],
    'above 100' => [['battery_percent' => 101]],
    'not a number' => [['battery_percent' => 'abc']],
    'decimal' => [['battery_percent' => 50.5]],
]);

it('accepts the boundary values', function (int $percent) {
    $device = Device::factory()->create();

    $this->postJson("/api/devices/{$device->uuid}/ping", ['battery_percent' => $percent])
        ->assertCreated();
})->with([0, 100]);

it('returns 404 for an unknown device', function () {
    $this->postJson('/api/devices/'.Str::uuid().'/ping', ['battery_percent' => 50])
        ->assertNotFound()
        ->assertExactJson(['message' => 'Not found.']);

    $this->assertDatabaseCount('pings', 0);
});

it('returns validation errors as JSON even without an Accept header', function () {
    $device = Device::factory()->create();

    $this->post("/api/devices/{$device->uuid}/ping", ['battery_percent' => 101])
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonValidationErrors('battery_percent');
});
