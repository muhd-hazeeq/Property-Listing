<?php

namespace App\Http\Controllers;

use App\Notifications\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/**
 * The contact page. Open to guests, because a suspended user can't log in
 * and this is where they ask about it.
 */
class ContactController extends Controller
{
    public function create()
    {
        return inertia('Contact');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        // An "on-demand" notification: to an address rather than a User.
        Notification::route('mail', config('mail.contact'))
            ->notify(new ContactMessage(...$validated));

        return back()->with('success', 'Your message was sent. We will reply to '.$validated['email'].'.');
    }
}
