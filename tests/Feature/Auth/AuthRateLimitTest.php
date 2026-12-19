<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_ups_are_limited_per_ip_address(): void
    {
        // Attempts count even when the form has mistakes.
        for ($i = 0; $i < 20; $i++) {
            $this->post('/register')->assertSessionHasErrors('name');
        }

        $valid = ['name' => 'Test', 'email' => 'test@example.com', 'password' => 'password', 'password_confirmation' => 'password'];
        $this->post('/register', $valid)
            ->assertSessionHasErrors(['email' => 'Too many sign-ups from your network. Please try again in an hour.']);
        $this->assertGuest();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->post('/register', $valid);
        $this->assertAuthenticated();
    }

    public function test_reset_links_are_limited_per_email_address(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'owner@example.com']);
        $tooMany = ['email' => 'Too many password reset requests. Please try again in an hour.'];

        // From different networks and in different capitals: still one inbox.
        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
                ->post('/forgot-password', ['email' => $i % 2 ? $user->email : 'OWNER@example.com']);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.6'])
            ->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasErrors($tooMany);

        // Someone else can still ask for a link.
        $other = User::factory()->create();
        $this->post('/forgot-password', ['email' => $other->email])->assertSessionHasNoErrors();
    }

    public function test_reset_requests_are_limited_per_ip_address(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post('/forgot-password', ['email' => "nobody{$i}@example.com"]);
        }

        $this->post('/forgot-password', ['email' => 'one-more@example.com'])
            ->assertSessionHasErrors(['email' => 'Too many password reset requests. Please try again in an hour.']);
    }

    public function test_other_limits_show_a_message_instead_of_an_error_page(): void
    {
        $this->actingAs(User::factory()->unverified()->create());
        Notification::fake();

        for ($i = 0; $i < 6; $i++) {
            $this->post(route('verification.send'))->assertSessionHas('success');
        }

        $this->from('/dashboard')->post(route('verification.send'))
            ->assertRedirect('/dashboard')
            ->assertSessionHas('error', 'Too many attempts. Please wait a minute and try again.');
    }
}
