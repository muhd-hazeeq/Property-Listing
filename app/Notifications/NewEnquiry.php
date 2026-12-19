<?php

namespace App\Notifications;

use App\Models\Enquiry;
use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emails a listing's owner when someone sends an enquiry.
 *
 * ShouldQueue: the email is sent by the queue worker, so the sender
 * doesn't wait for the mail server (or see an error if it is down).
 */
class NewEnquiry extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Enquiry $enquiry) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $sender = $this->enquiry->sender;
        $listing = $this->enquiry->listing;

        $mail = (new MailMessage)
            ->subject("New enquiry: {$listing->title}")
            // Replying to the email goes straight to the person who asked.
            ->replyTo($sender->email, $sender->name)
            ->greeting("Hi {$notifiable->name},")
            // The template escapes HTML itself; MailText also stops Markdown,
            // so a message can't hide a link or load an image.
            ->line(MailText::plain($sender->name).' sent an enquiry about **'.MailText::plain($listing->title).'**:')
            ->line(collect(preg_split('/\R/', $this->enquiry->message))
                ->map(fn (string $line) => '> '.MailText::plain($line))
                ->implode("\n"));

        if ($this->enquiry->phone) {
            $mail->line("Phone: {$this->enquiry->phone}");
        }

        return $mail
            ->line('Reply to this email to answer them directly.')
            ->action('View your enquiries', route('enquiries.index'));
    }
}
