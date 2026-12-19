<?php

namespace Tests\Feature;

use App\Notifications\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = [
        'name' => 'Siti',
        'email' => 'siti@example.com',
        'message' => 'Why is my account suspended?',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        config(['mail.contact' => 'support@example.com']);
    }

    public function test_guests_can_open_the_page(): void
    {
        $this->get(route('contact.create'))->assertInertia(fn (Assert $page) => $page->component('Contact'));
    }

    public function test_a_message_goes_to_the_contact_address_with_the_sender_as_reply_to(): void
    {
        $this->post(route('contact.store'), self::MESSAGE)->assertSessionHas('success');

        Notification::assertSentOnDemand(ContactMessage::class, function ($mail, $channels, AnonymousNotifiable $to) {
            $this->assertSame('support@example.com', $to->routes['mail']);
            $this->assertSame([['siti@example.com', 'Siti']], $mail->toMail($to)->replyTo);

            return true;
        });
    }

    public function test_incomplete_messages_are_rejected(): void
    {
        $this->post(route('contact.store'), ['name' => '', 'email' => 'nope', 'message' => 'Hi'])
            ->assertSessionHasErrors(['name', 'email', 'message']);

        Notification::assertNothingSent();
    }

    public function test_the_sixth_message_in_an_hour_is_refused_with_an_explanation(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post(route('contact.store'), self::MESSAGE)->assertSessionHasNoErrors();
        }

        $this->post(route('contact.store'), self::MESSAGE)->assertSessionHasErrors('message');
        Notification::assertSentOnDemandTimes(ContactMessage::class, 5);
    }

    public function test_links_in_a_message_stay_plain_text(): void
    {
        $html = (string) (new ContactMessage('[x](https://evil.test)', 'a@example.com', '![y](https://evil.test/y.png)'))
            ->toMail(new AnonymousNotifiable)->render();

        $this->assertStringNotContainsString('href="https://evil.test', $html);
        $this->assertStringNotContainsString('src="https://evil.test', $html);
    }
}
