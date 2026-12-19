<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Laravel's password reset email, sent by the queue worker (see ConfirmEmail).
 *
 * ShouldBeEncrypted: the link is as good as a password while it's valid, so
 * it must not be readable in the jobs table. Laravel stores only a hash of it
 * in password_reset_tokens for the same reason.
 */
class ResetPasswordLink extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 600];

    public bool $deleteWhenMissingModels = true;
}
