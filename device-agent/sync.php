<?php

/**
 * Run on a schedule (cron/Task Scheduler) from a machine on the office LAN
 * that can reach the ZKTeco devices. Pulls attendance logs and pushes them
 * to the hosted attendance app, and provisions any employees missing from
 * each device's user list.
 *
 * Usage: php sync.php
 */

require __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;
use Rats\Zkteco\Lib\ZKTeco;

$config = require __DIR__ . '/config.php';

if (empty($config['api_token'])) {
    fwrite(STDERR, "config.php: api_token is not set. Run 'php artisan agent:make-token <email>' on the server first.\n");
    exit(1);
}

$http = new Client([
    'base_uri' => rtrim($config['cloud_base_url'], '/') . '/api/',
    'timeout' => $config['http_timeout'] ?? 15,
    'headers' => [
        'Authorization' => 'Bearer ' . $config['api_token'],
        'Accept' => 'application/json',
    ],
]);

function log_line(string $message): void
{
    echo '[' . date('Y-m-d H:i:s') . "] $message\n";
}

try {
    $devices = json_decode($http->get('devices')->getBody(), true)['data'] ?? [];
} catch (\Throwable $e) {
    fwrite(STDERR, "Failed to fetch device list from cloud: {$e->getMessage()}\n");
    exit(1);
}

if (empty($devices)) {
    log_line('No devices registered in the cloud app. Nothing to do.');
    exit(0);
}

try {
    $employees = json_decode($http->get('employees')->getBody(), true)['data'] ?? [];
} catch (\Throwable $e) {
    fwrite(STDERR, "Failed to fetch employee list from cloud: {$e->getMessage()}\n");
    $employees = [];
}

foreach ($devices as $device) {
    $ip = $device['ip'];
    $deviceId = $device['id'];

    log_line("Connecting to device #{$deviceId} ({$device['name']}, {$ip})...");

    $zk = new ZKTeco($ip, 4370);

    if (!$zk->connect()) {
        log_line("  Could not reach {$ip}, skipping.");
        continue;
    }

    try {
        $http->post("devices/{$deviceId}/heartbeat");
    } catch (\Throwable $e) {
        log_line("  Heartbeat push failed: {$e->getMessage()}");
    }

    try {
        $records = $zk->getAttendance();

        if (!empty($records)) {
            $response = $http->post("devices/{$deviceId}/attendance", [
                'json' => ['records' => $records],
            ]);
            $result = json_decode($response->getBody(), true);
            log_line("  Synced " . count($records) . " log entries — {$result['attendance_created']} attendance, {$result['leave_created']} leave, {$result['skipped']} skipped.");
        } else {
            log_line('  No new attendance records on device.');
        }
    } catch (\Throwable $e) {
        log_line("  Attendance sync failed: {$e->getMessage()}");
    }

    try {
        $deviceUsers = $zk->getUser() ?: [];
        $deviceUserIds = array_column($deviceUsers, 'userid');
        $deviceUids = array_column($deviceUsers, 'uid');
        $missing = array_filter($employees, fn ($e) => !in_array((string) $e['id'], $deviceUserIds, true));

        $nextUid = $deviceUids ? (max($deviceUids) + 1) : 1;
        foreach ($missing as $employee) {
            // ZKTeco device name field is capped at 24 chars; password is left
            // blank (the employee pin_code is a bcrypt hash, not a device PIN).
            $zk->setUser($nextUid++, $employee['id'], substr($employee['name'], 0, 24), '', '0', '0');
        }

        if (!empty($missing)) {
            log_line('  Provisioned ' . count($missing) . ' new employee(s) onto device.');
        }
    } catch (\Throwable $e) {
        log_line("  Employee provisioning failed: {$e->getMessage()}");
    }

    $zk->disconnect();
}

log_line('Done.');
