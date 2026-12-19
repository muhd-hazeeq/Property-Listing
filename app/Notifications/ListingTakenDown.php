<?php

namespace App\Notifications;

use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an owner that an admin took their listing down, and why.
 */
class ListingTakenDown extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $title, public string $reason) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your listing was taken down')
            ->greeting("Hi {$notifiable->name},")
            ->line('Your listing **'.MailText::plain($this->title).'** is no longer on the site. The reason:')
            ->line('> '.MailText::plain($this->reason))
            ->line('You can still see and edit it under My listings. Once it is fixed, [contact us]('.route('contact.create').') and we will look at it again.')
            ->action('My listings', route('dashboard', ['tab' => 'removed']));
    }
}
