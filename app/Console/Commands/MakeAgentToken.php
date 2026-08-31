<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAgentToken extends Command
{
    protected $signature = 'agent:make-token {email : Email of the existing admin user the token belongs to}';

    protected $description = 'Mint a Sanctum API token for the office-LAN device agent to authenticate with';

    public function handle()
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (!$user) {
            $this->error("No user found with email {$this->argument('email')}");

            return self::FAILURE;
        }

        $token = $user->createToken('device-agent', ['device-agent'])->plainTextToken;

        $this->info('Token created. Put this in the device agent\'s config.php — it will not be shown again:');
        $this->line($token);

        return self::SUCCESS;
    }
}
