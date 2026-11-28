<?php

namespace App\Actions;

use App\Models\Device;
use App\Models\Ping;

class RecordPing
{
    public function handle(Device $device, int $batteryPercent): Ping
    {
        return $device->pings()->create([
            'battery_percent' => $batteryPercent,
        ]);
    }
}
