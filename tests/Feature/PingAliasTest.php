<?php

use App\Models\Device;
use Illuminate\Support\Str;

it('records a ping by uuid in the body', function () {
    $device = Device::factory()->create();

    $this->postJson('/api/ping', ['uuid' => $device->uuid, 'battery_percent' => 85])
        ->assertCreated()
        ->assertExactJson(['status' => 'ok']);

    $this->assertDatabaseHas('pings', [
        'device_id' => $device->id,
        'battery_percent' => 85,
    ]);
});

it('returns 404 for an unknown device', function () {
    $this->postJson('/api/ping', ['uuid' => (string) Str::uuid(), 'battery_percent' => 50])
        ->assertNotFound()
        ->assertExactJson(['message' => 'Not found.']);

    $this->assertDatabaseCount('pings', 0);
});

it('validates uuid and battery_percent', function (array $payload, string $field) {
    $this->postJson('/api/ping', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'missing uuid' => [['battery_percent' => 50], 'uuid'],
    'malformed uuid' => [['uuid' => 'abc', 'battery_percent' => 50], 'uuid'],
    'battery out of range' => [['uuid' => '9b2f1c4e-8d3a-4f6b-a1c2-3e4d5f6a7b8c', 'battery_percent' => 101], 'battery_percent'],
]);
