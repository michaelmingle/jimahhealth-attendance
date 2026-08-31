<?php

namespace App\Services;

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\LeaveController;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\FingerDevices;
use App\Models\Leave;

class AttendanceSyncService
{
    /**
     * Persist a batch of raw ZKTeco attendance log records pushed by the
     * local device agent. Mirrors the dedup/late-time/overtime logic that
     * used to run inline against a live device connection.
     *
     * @param  array<int, array{uid: mixed, id: mixed, state: mixed, timestamp: string, type: int}>  $records
     * @return array{attendance_created: int, leave_created: int, skipped: int}
     */
    public function processDeviceLog(FingerDevices $device, array $records): array
    {
        $attendanceCreated = 0;
        $leaveCreated = 0;
        $skipped = 0;

        foreach ($records as $value) {
            $employee = Employee::whereId($value['id'])->first();

            if (!$employee) {
                $skipped++;
                continue;
            }

            if ($value['type'] == 0) {
                if (
                    Attendance::whereAttendance_date(date('Y-m-d', strtotime($value['timestamp'])))
                        ->whereEmp_id($value['id'])
                        ->whereType(0)
                        ->first()
                ) {
                    $skipped++;
                    continue;
                }

                $attTable = new Attendance();
                $attTable->uid = $value['uid'];
                $attTable->emp_id = $value['id'];
                $attTable->state = $value['state'];
                $attTable->attendance_time = date('H:i:s', strtotime($value['timestamp']));
                $attTable->attendance_date = date('Y-m-d', strtotime($value['timestamp']));
                $attTable->type = $value['type'];

                if (!($employee->schedules->first()->time_in >= $attTable->attendance_time)) {
                    $attTable->status = 0;
                    AttendanceController::lateTimeDevice($value['timestamp'], $employee);
                }

                $attTable->save();
                $attendanceCreated++;
            } else {
                if (
                    Leave::whereLeave_date(date('Y-m-d', strtotime($value['timestamp'])))
                        ->whereEmp_id($value['id'])
                        ->whereType(1)
                        ->first()
                ) {
                    $skipped++;
                    continue;
                }

                $lveTable = new Leave();
                $lveTable->uid = $value['uid'];
                $lveTable->emp_id = $value['id'];
                $lveTable->state = $value['state'];
                $lveTable->leave_time = date('H:i:s', strtotime($value['timestamp']));
                $lveTable->leave_date = date('Y-m-d', strtotime($value['timestamp']));
                $lveTable->type = $value['type'];

                if (!($employee->schedules->first()->time_out >= $lveTable->leave_time)) {
                    $lveTable->status = 0;
                } else {
                    LeaveController::overTimeDevice($value['timestamp'], $employee);
                }

                $lveTable->save();
                $leaveCreated++;
            }
        }

        $device->forceFill(['last_seen_at' => now()])->save();

        return [
            'attendance_created' => $attendanceCreated,
            'leave_created' => $leaveCreated,
            'skipped' => $skipped,
        ];
    }
}
