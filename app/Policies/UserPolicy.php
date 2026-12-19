<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    // Admins can't suspend each other or themselves, so nobody can lock
    // every admin out. Remove the role first (php artisan user:admin).
    public function suspend(User $admin, User $user): bool
    {
        return $admin->is_admin && ! $user->is_admin;
    }
}
