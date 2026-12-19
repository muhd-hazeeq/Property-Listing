<?php

namespace App\Notifications;

use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A message from the contact page, sent to the site's own address.
 */
class ContactMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $name, public string $email, public string $message) {}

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
            ->subject('Contact page message')
            ->replyTo($this->email, $this->name)
            ->greeting('New message')
            ->line(MailText::plain("{$this->name} ({$this->email}) wrote:"))
            ->line(collect(preg_split('/\R/', $this->message))
                ->map(fn (string $line) => '> '.MailText::plain($line))
                ->implode("\n"))
            // Anyone can type any address into the form.
            ->line('Reply to this email to answer. The address was typed in by the sender and has not been checked.');
    }
}
