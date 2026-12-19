<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status') === 'suspended' ? 'suspended' : 'all';
        $keywords = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $users = User::query()->when($keywords !== '', function ($query) use ($keywords) {
            // % and _ are wildcards in LIKE. Emails often contain _, so they
            // are escaped (with !) to match themselves, not ignored.
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($keywords)).'%';

            $query->whereRaw("(lower(name) like ? escape '!' or lower(email) like ? escape '!')", [$like, $like]);
        });

        $suspended = (clone $users)->whereNotNull('suspended_at');

        return inertia('Admin/Users', [
            'filters' => (object) array_filter(['q' => $keywords]),
            'status' => $status,
            'counts' => [
                'all' => (clone $users)->count(),
                'suspended' => (clone $suspended)->count(),
            ],
            'users' => ($status === 'suspended' ? $suspended : $users)
                ->select(['id', 'name', 'email', 'is_admin', 'suspended_at', 'created_at'])
                ->withCount(['listings as live_count' => fn ($query) => $query->published()])
                ->latest()
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }
}
