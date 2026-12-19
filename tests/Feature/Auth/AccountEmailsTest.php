<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

/**
 * An email service that is down or refuses a message must not break pages.
 */
class AccountEmailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The real queue, as on the live site, with a mailer that always fails.
        config(['queue.default' => 'database', 'mail.default' => 'broken', 'mail.mailers.broken' => ['transport' => 'broken']]);
        Mail::extend('broken', fn () => new class extends AbstractTransport
        {
            protected function doSend(SentMessage $message): void
            {
                throw new TransportException('Refused.');
            }

            public function __toString(): string
            {
                return 'broken';
            }
        });
    }

    public function test_signing_up_works_while_email_is_refused(): void
    {
        $this->post('/register', [
            'name' => 'Siti',
            'email' => 'siti@example.com',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseCount('jobs', 1);

        // The worker fails, and keeps the email to try again a minute later.
        Artisan::call('queue:work', ['--once' => true]);
        $this->assertDatabaseCount('failed_jobs', 0);
        $job = DB::table('jobs')->sole();
        $this->assertSame(1, $job->attempts);
        $this->assertEqualsWithDelta(now()->addMinute()->timestamp, $job->available_at, 5);
    }

    public function test_the_other_account_emails_dont_break_pages_either(): void
    {
        $user = User::factory()->unverified()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->actingAs($user)->post(route('verification.send'))->assertSessionHas('status', 'verification-link-sent');

        $this->assertDatabaseCount('jobs', 2);
    }

    public function test_a_password_reset_link_is_not_readable_in_the_queue(): void
    {
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        $command = json_decode(DB::table('jobs')->sole()->payload)->data->command;
        $this->assertStringNotContainsString('token', $command);
        $this->assertStringContainsString('ResetPasswordLink', decrypt($command));
    }
}
