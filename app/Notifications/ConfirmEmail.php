<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Laravel's "confirm your email address" message, sent by the queue worker.
 * Laravel sends it during the sign-up itself, so a problem at the email
 * service would show an error page to someone whose account was just created.
 */
class ConfirmEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    // Seconds to wait before the second and third try.
    public array $backoff = [60, 600];

    // The account may be deleted before the email is sent.
    public bool $deleteWhenMissingModels = true;
}
