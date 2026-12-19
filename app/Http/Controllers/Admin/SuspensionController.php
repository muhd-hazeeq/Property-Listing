<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Suspending a user (POST) and lifting the suspension (DELETE). Nothing is
 * deleted: their listings are hidden while it lasts (Listing::visible()).
 */
class SuspensionController extends Controller
{
    public function store(User $user)
    {
        Gate::authorize('suspend', $user);

        $user->forceFill(['suspended_at' => $user->suspended_at ?? now()])->save();

        return back()->with('success', "{$user->name} was suspended. Their listings are hidden.");
    }

    public function destroy(User $user)
    {
        Gate::authorize('suspend', $user);

        $user->forceFill(['suspended_at' => null])->save();

        return back()->with('success', "{$user->name} can use the site again.");
    }
}
