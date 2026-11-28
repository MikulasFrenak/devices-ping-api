<?php

namespace App\Http\Controllers;

use App\Actions\RecordPing;
use App\Http\Requests\StorePingRequest;
use App\Http\Resources\PingResource;
use App\Models\Device;
use Illuminate\Http\JsonResponse;

class DevicePingController extends Controller
{
    public function store(StorePingRequest $request, Device $device, RecordPing $recordPing): JsonResponse
    {
        $ping = $recordPing->handle($device, $request->integer('battery_percent'));

        return PingResource::make($ping)
            ->response()
            ->setStatusCode(201);
    }
}
