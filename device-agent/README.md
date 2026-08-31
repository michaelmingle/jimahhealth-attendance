# Device agent

Runs on a PC/mini-server inside the office network (the fingerprint devices' LAN — cPanel hosting cannot reach them). Polls each ZKTeco device, pushes attendance to the hosted app, and provisions new employees onto the devices.

## Setup

1. Copy this `device-agent/` folder onto the office machine.
2. Install dependencies: `composer install` (needs PHP with the `sockets` extension enabled — same requirement the app already had for `rats/zkteco`).
3. On the server, mint a token for the agent:
   ```bash
   php artisan agent:make-token you@jimahhealth.com
   ```
   Copy the printed token.
4. `cp config.php.example config.php` and fill in `cloud_base_url` and `api_token`.
5. Test it once by hand: `php sync.php`. It should log each configured device, connect to it, and report how many attendance records/employees it synced.

## Scheduling (every 5 minutes)

**Linux/macOS (cron):**
```
*/5 * * * * cd /path/to/device-agent && php sync.php >> sync.log 2>&1
```

**Windows (Task Scheduler):**
- Program: `php.exe`
- Arguments: `sync.php`
- Start in: `C:\path\to\device-agent`
- Trigger: repeat every 5 minutes, indefinitely

## Notes

- One unreachable device doesn't stop the run — the agent logs it and moves on to the next device.
- Devices and employees are managed entirely from the cloud app's admin UI; the agent only reads that data and never needs direct DB access.
