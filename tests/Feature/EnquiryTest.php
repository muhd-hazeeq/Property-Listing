<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\NewEnquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EnquiryTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $buyer;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->owner = User::factory()->create();
        $this->buyer = User::factory()->create();
        $this->listing = Listing::factory()->for($this->owner, 'owner')->create();
    }

    private function send(array $data = [], ?User $as = null)
    {
        return $this->actingAs($as ?? $this->buyer)
            ->post(route('listing.enquiry.store', $this->listing), [
                'message' => 'Hi, is this still available? I would like to view it.',
                ...$data,
            ]);
    }

    public function test_a_logged_in_user_can_send_an_enquiry_and_the_owner_is_emailed(): void
    {
        $this->send(['phone' => '012-345 6789'])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $enquiry = Enquiry::sole();
        $this->assertTrue($enquiry->sender->is($this->buyer));
        $this->assertTrue($enquiry->listing->is($this->listing));
        $this->assertSame('012-345 6789', $enquiry->phone);
        $this->assertNull($enquiry->read_at);

        Notification::assertSentTo($this->owner, NewEnquiry::class, fn ($notification) => $notification->enquiry->is($enquiry));
        Notification::assertNotSentTo($this->buyer, NewEnquiry::class);
    }

    public function test_the_email_replies_to_the_sender_and_shows_the_message(): void
    {
        $this->send(['message' => "Hello <b>owner</b>,\nis parking included?"]);

        $mail = (new NewEnquiry(Enquiry::sole()))->toMail($this->owner);

        $this->assertSame([[$this->buyer->email, $this->buyer->name]], $mail->replyTo);
        $this->assertStringContainsString($this->listing->title, $mail->subject);

        // The template escapes HTML, so the tags show as text, not markup.
        $html = (string) $mail->render();
        $this->assertStringContainsString('&lt;b&gt;owner&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>owner</b>', $html);
    }

    public function test_markdown_in_a_message_stays_plain_text_in_the_email(): void
    {
        $this->send(['message' => "Hello\n[Claim refund](https://evil.test) ![x](https://evil.test/x.png)"]);

        $html = (string) (new NewEnquiry(Enquiry::sole()))->toMail($this->owner)->render();

        $this->assertStringNotContainsString('href="https://evil.test', $html);
        $this->assertStringNotContainsString('src="https://evil.test', $html);
        $this->assertStringContainsString('[Claim refund](https://evil.test)', $html);
    }

    public function test_guests_cannot_send_and_the_contact_link_sends_them_to_log_in(): void
    {
        $this->post(route('listing.enquiry.store', $this->listing), ['message' => 'Hello, is it available?'])
            ->assertRedirect(route('login'));

        // After logging in they come back to the listing's contact form.
        $this->get(route('listing.contact', $this->listing))->assertRedirect(route('login'));
        $this->actingAs($this->buyer)->get(route('listing.contact', $this->listing))
            ->assertRedirect(route('listing.show', $this->listing).'#contact');

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_owners_cannot_enquire_about_their_own_listing(): void
    {
        $this->send(as: $this->owner)->assertForbidden();

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_deleted_listings_cannot_be_enquired_about(): void
    {
        $this->listing->delete();

        $this->send()->assertNotFound();
    }

    public function test_the_message_and_phone_are_validated(): void
    {
        $this->send(['message' => 'Hi'])->assertSessionHasErrors('message');
        $this->send(['message' => str_repeat('a', 2001)])->assertSessionHasErrors('message');
        $this->send(['phone' => 'call me'])->assertSessionHasErrors('phone');
        $this->send(['phone' => '+60 12-345 6789'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('enquiries', 1);
    }

    public function test_sending_is_limited_to_ten_an_hour(): void
    {
        foreach (range(1, 10) as $i) {
            $this->send()->assertSessionHasNoErrors();
        }

        $this->send()->assertSessionHasErrors(['message' => 'You have sent a lot of enquiries recently. Please try again in an hour.']);
        $this->assertDatabaseCount('enquiries', 10);
    }

    public function test_the_inbox_shows_only_enquiries_about_my_listings(): void
    {
        $mine = Enquiry::factory()->for($this->listing)->for($this->buyer, 'sender')->create();
        Enquiry::factory()->create(); // about someone else's listing

        $this->actingAs($this->owner)->get(route('enquiries.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Enquiry/Index')
                ->has('enquiries.data', 1)
                ->where('enquiries.data.0.id', $mine->id)
                ->where('enquiries.data.0.sender.email', $this->buyer->email)
                ->where('auth.unreadEnquiries', 1));
    }

    public function test_enquiries_about_a_soft_deleted_listing_stay_in_the_inbox(): void
    {
        Enquiry::factory()->for($this->listing)->create();
        $this->listing->delete();

        $this->actingAs($this->owner)->get(route('enquiries.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('enquiries.data', 1)
                ->whereNot('enquiries.data.0.listing.deleted_at', null));
    }

    public function test_the_owner_can_mark_an_enquiry_read_and_unread(): void
    {
        $enquiry = Enquiry::factory()->for($this->listing)->create();

        $this->actingAs($this->owner)->patch(route('enquiries.update', $enquiry), ['read' => true]);
        $this->assertNotNull($enquiry->fresh()->read_at);

        $this->actingAs($this->owner)->patch(route('enquiries.update', $enquiry), ['read' => false]);
        $this->assertNull($enquiry->fresh()->read_at);
    }

    public function test_nobody_else_can_mark_an_enquiry(): void
    {
        $enquiry = Enquiry::factory()->for($this->listing)->for($this->buyer, 'sender')->create();

        // Not even the person who sent it.
        $this->actingAs($this->buyer)->patch(route('enquiries.update', $enquiry), ['read' => true])
            ->assertForbidden();
        $this->assertNull($enquiry->fresh()->read_at);
    }

    public function test_the_listing_page_tells_each_visitor_what_they_can_do(): void
    {
        $this->get(route('listing.show', $this->listing))
            ->assertInertia(fn (Assert $page) => $page->where('listing.can.enquire', false)->where('enquiries', null));

        $this->actingAs($this->owner)->get(route('listing.show', $this->listing))
            ->assertInertia(fn (Assert $page) => $page->where('listing.can.enquire', false)->where('enquiries.received', 0));

        $this->send();
        $this->actingAs($this->buyer)->get(route('listing.show', $this->listing))
            ->assertInertia(fn (Assert $page) => $page->where('listing.can.enquire', true)->whereNot('enquiries.lastSentAt', null));
    }

    public function test_deleting_an_account_deletes_the_enquiries_it_sent(): void
    {
        $this->send();

        $this->buyer->delete();

        $this->assertDatabaseCount('enquiries', 0);
    }
}
