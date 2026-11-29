<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Command\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('users:promote-administrator {email : Email of an existing user}', function (): int {
    $user = User::where('email', strtolower($this->argument('email')))->first();

    if ($user === null) {
        $this->error('No user was found with that email address.');

        return Command::FAILURE;
    }

    $user->role = User::ROLE_ADMINISTRATOR;
    $user->save();
    $this->info('Administrator access granted.');

    return Command::SUCCESS;
})->purpose('Grant administrator access to an existing account');
