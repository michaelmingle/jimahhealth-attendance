<?php

use App\Http\Controllers\Api\DeviceSyncController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Consumed by the office-LAN device agent (see device-agent/) — it can
// reach the fingerprint devices directly, this app cannot.
Route::middleware(['auth:sanctum', 'ability:device-agent'])->group(function () {
    Route::get('/devices', [DeviceSyncController::class, 'devices']);
    Route::get('/employees', [DeviceSyncController::class, 'employees']);
    Route::post('/devices/{fingerDevice}/heartbeat', [DeviceSyncController::class, 'heartbeat']);
    Route::post('/devices/{fingerDevice}/attendance', [DeviceSyncController::class, 'attendance']);
});
