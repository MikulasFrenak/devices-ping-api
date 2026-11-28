<?php

namespace App\Http\Controllers;

use App\Actions\RecordPing;
use App\Http\Requests\StorePingByUuidRequest;
use App\Http\Resources\PingResource;
use App\Models\Device;
use Illuminate\Http\JsonResponse;

class PingController extends Controller
{
    public function store(StorePingByUuidRequest $request, RecordPing $recordPing): JsonResponse
    {
        $device = Device::where('uuid', $request->string('uuid'))->firstOrFail();

        $ping = $recordPing->handle($device, $request->integer('battery_percent'));

        return PingResource::make($ping)
            ->response()
            ->setStatusCode(201);
    }
}
