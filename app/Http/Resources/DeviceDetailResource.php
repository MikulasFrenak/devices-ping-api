<?php

namespace App\Http\Resources;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Device
 */
class DeviceDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'last_ping' => $this->latestPing?->created_at?->utc()->format('Y-m-d\TH:i:s\Z'),
            'last_battery_percent' => $this->latestPing?->battery_percent,
        ];
    }
}
