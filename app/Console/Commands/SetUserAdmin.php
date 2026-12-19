<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * The only way to make an admin. No page can do it, so a bug in a form can
 * never give someone the role.
 */
class SetUserAdmin extends Command
{
    protected $signature = 'user:admin {email} {--remove : Take the admin role away}';

    protected $description = 'Give a user the admin role, or take it away';

    public function handle(): int
    {
        $user = User::firstWhere('email', $this->argument('email'));

        if (! $user) {
            $this->error('No user has that email address.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => ! $this->option('remove')])->save();

        $this->info($user->name.($user->is_admin ? ' is now an admin.' : ' is no longer an admin.'));

        return self::SUCCESS;
    }
}
