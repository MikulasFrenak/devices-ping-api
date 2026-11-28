<?php

use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DevicePingController;
use App\Http\Controllers\PingController;
use Illuminate\Support\Facades\Route;

Route::get('devices', [DeviceController::class, 'index']);
Route::post('devices', [DeviceController::class, 'store']);
Route::get('devices/{device:uuid}', [DeviceController::class, 'show']);
Route::post('devices/{device:uuid}/ping', [DevicePingController::class, 'store']);
Route::post('ping', [PingController::class, 'store']);
