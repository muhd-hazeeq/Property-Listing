<?php

namespace App\Notifications;

use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The daily email about new listings for a user's saved searches.
 */
class NewSearchMatches extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Plain values rather than models, so the email still goes out if a
     * search or listing is deleted while it waits in the queue.
     *
     * @param  list<array{description: string, url: string, count: int, listings: list<array{title: string, price: string, url: string}>}>  $searches
     */
    public function __construct(public array $searches) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('New listings for your saved searches')
            ->greeting("Hi {$notifiable->name},")
            ->line('New listings match what you are looking for.');

        foreach ($this->searches as $search) {
            $mail->line('**'.MailText::plain($search['description'])."** ({$search['count']} new)");

            foreach ($search['listings'] as $listing) {
                $mail->line("{$listing['price']}: [".MailText::plain($listing['title'])."]({$listing['url']})");
            }

            $mail->line("[See all results]({$search['url']})");
        }

        return $mail
            ->action('Manage saved searches', route('searches.index'))
            ->line('You can pause these emails or delete a search there.');
    }
}
