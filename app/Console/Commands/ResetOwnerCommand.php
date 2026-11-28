<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ResetOwnerCommand extends Command
{
    protected $signature = 'assistant:reset-owner {email=owner@myai.local} {password=assistant123}';

    protected $description = 'Create or reset the Personal AI Assistant owner login credentials';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $password = (string) $this->argument('password');

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Owner',
                'password' => $password,
            ]
        );

        $this->info("Owner account ready: {$email} / {$password}");

        return self::SUCCESS;
    }
}
