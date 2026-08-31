<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\FingerDevices;
use App\Services\AttendanceSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceSyncController extends Controller
{
    /**
     * Devices the local agent should poll, with the connection details it
     * needs to reach them on the office LAN.
     */
    public function devices(): JsonResponse
    {
        $devices = FingerDevices::select('id', 'name', 'ip')->get();

        return response()->json(['data' => $devices]);
    }

    /**
     * Employees that should exist on each device, so the agent can diff
     * against the device's own user list and provision anyone missing.
     */
    public function employees(): JsonResponse
    {
        $employees = Employee::select('id', 'name')->get();

        return response()->json(['data' => $employees]);
    }

    public function heartbeat(FingerDevices $fingerDevice): JsonResponse
    {
        $fingerDevice->forceFill(['last_seen_at' => now()])->save();

        return response()->json(['status' => 'ok']);
    }

    public function attendance(Request $request, FingerDevices $fingerDevice, AttendanceSyncService $service): JsonResponse
    {
        $validated = $request->validate([
            'records' => ['array'],
            'records.*.uid' => ['required'],
            'records.*.id' => ['required'],
            'records.*.state' => ['required'],
            'records.*.timestamp' => ['required', 'string'],
            'records.*.type' => ['required', 'integer'],
        ]);

        $result = $service->processDeviceLog($fingerDevice, $validated['records'] ?? []);

        return response()->json(['status' => 'ok'] + $result);
    }
}
