<?php

use App\Models\Device;
use App\Models\Ping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

describe('POST /api/devices', function () {
    it('creates a device', function () {
        $uuid = (string) Str::uuid();

        $response = $this->postJson('/api/devices', [
            'uuid' => $uuid,
            'name' => 'Kitchen sensor',
        ]);

        $device = Device::firstWhere('uuid', $uuid);

        $response->assertCreated()
            ->assertExactJson([
                'id' => $device->id,
                'uuid' => $uuid,
                'name' => 'Kitchen sensor',
            ]);
    });

    it('requires uuid and name', function (string $missing) {
        $payload = ['uuid' => (string) Str::uuid(), 'name' => 'Kitchen sensor'];
        unset($payload[$missing]);

        $this->postJson('/api/devices', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($missing);
    })->with(['uuid', 'name']);

    it('rejects a uuid that is not a UUID', function () {
        $this->postJson('/api/devices', ['uuid' => 'not-a-uuid', 'name' => 'Kitchen sensor'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('uuid');
    });

    it('rejects a duplicate uuid', function () {
        $device = Device::factory()->create();

        $this->postJson('/api/devices', ['uuid' => $device->uuid, 'name' => 'Another'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('uuid');

        expect(Device::count())->toBe(1);
    });

    it('rejects a name longer than 255 characters', function () {
        $this->postJson('/api/devices', ['uuid' => (string) Str::uuid(), 'name' => str_repeat('a', 256)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    });
});

describe('GET /api/devices/{uuid}', function () {
    it('returns the latest ping of a device', function () {
        $device = Device::factory()->create(['name' => 'Kitchen sensor']);

        $this->travelTo('2026-05-26 09:00:00');
        $device->pings()->create(['battery_percent' => 90]);

        $this->travelTo('2026-05-26 10:00:00');
        $device->pings()->create(['battery_percent' => 85]);

        $this->getJson("/api/devices/{$device->uuid}")
            ->assertOk()
            ->assertExactJson([
                'uuid' => $device->uuid,
                'name' => 'Kitchen sensor',
                'last_ping' => '2026-05-26T10:00:00Z',
                'last_battery_percent' => 85,
            ]);
    });

    it('returns nulls for a device without pings', function () {
        $device = Device::factory()->create();

        $this->getJson("/api/devices/{$device->uuid}")
            ->assertOk()
            ->assertExactJson([
                'uuid' => $device->uuid,
                'name' => $device->name,
                'last_ping' => null,
                'last_battery_percent' => null,
            ]);
    });

    it('returns 404 for an unknown device', function () {
        $this->getJson('/api/devices/'.Str::uuid())
            ->assertNotFound()
            ->assertExactJson(['message' => 'Not found.']);
    });

    it('returns 404 as JSON even without an Accept header', function () {
        $this->get('/api/devices/'.Str::uuid())
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    });
});

describe('GET /api/devices', function () {
    it('lists devices as a bare array with their last battery level', function () {
        $first = Device::factory()->create();
        $second = Device::factory()->create();

        $first->pings()->create(['battery_percent' => 40]);
        $first->pings()->create(['battery_percent' => 35]);

        $this->getJson('/api/devices')
            ->assertOk()
            ->assertExactJson([
                ['uuid' => $first->uuid, 'name' => $first->name, 'last_battery_percent' => 35],
                ['uuid' => $second->uuid, 'name' => $second->name, 'last_battery_percent' => null],
            ]);
    });

    it('returns an empty array when there are no devices', function () {
        $this->getJson('/api/devices')
            ->assertOk()
            ->assertExactJson([]);
    });

    it('runs a constant number of queries regardless of device count', function () {
        Ping::factory()->count(10)->create();

        DB::enableQueryLog();
        $this->getJson('/api/devices')->assertOk()->assertJsonCount(10);

        expect(DB::getQueryLog())->toHaveCount(2);
    });
});
