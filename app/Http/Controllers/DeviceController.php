<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDeviceRequest;
use App\Http\Resources\DeviceDetailResource;
use App\Http\Resources\DeviceListItemResource;
use App\Http\Resources\DeviceResource;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DeviceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $devices = Device::query()
            ->with('latestPing')
            ->orderBy('id')
            ->get();

        return DeviceListItemResource::collection($devices);
    }

    public function store(StoreDeviceRequest $request): JsonResponse
    {
        $device = Device::create($request->validated());

        return DeviceResource::make($device)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Device $device): DeviceDetailResource
    {
        return DeviceDetailResource::make($device->load('latestPing'));
    }
}
