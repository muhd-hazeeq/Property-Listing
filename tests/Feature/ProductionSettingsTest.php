<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ProductionSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TrustProxies::flushState();

        parent::tearDown();
    }

    private function goLive(?string $proxies): void
    {
        config(['app.url' => 'https://properly.example', 'app.trusted_proxies' => $proxies]);
        (new AppServiceProvider($this->app))->boot();
        Route::get('/whoami', fn () => [request()->ip(), request()->isSecure(), url('/buy')]);
    }

    private function asProxy(): static
    {
        return $this->withHeaders([
            'X-Forwarded-For' => '203.0.113.9',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'evil.example',
        ]);
    }

    public function test_a_trusted_proxy_passes_on_the_visitors_address_and_https(): void
    {
        $this->goLive('*');

        $this->asProxy()->get('/whoami')
            ->assertExactJson(['203.0.113.9', true, 'https://properly.example/buy'])
            ->assertHeader('Strict-Transport-Security');
    }

    public function test_the_headers_are_ignored_without_a_trusted_proxy(): void
    {
        $this->goLive(null);

        $this->asProxy()->get('http://localhost/whoami')
            ->assertExactJson(['127.0.0.1', false, 'https://properly.example/buy'])
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_reset_links_ignore_a_fake_host(): void
    {
        $this->goLive('*');
        Notification::fake();
        $user = User::factory()->create();

        $this->withHeaders(['Host' => 'evil.example'])->asProxy()->post('http://evil.example/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, fn ($mail) => str_starts_with(
            $mail->toMail($user)->actionUrl, 'https://properly.example/reset-password/',
        ));
    }

    public function test_the_email_confirmation_link_works_behind_a_proxy(): void
    {
        $this->goLive('*');
        $user = User::factory()->unverified()->create();
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->assertStringStartsWith('https://properly.example/', $link);

        // The proxy forwards it to the app as plain HTTP.
        $this->actingAs($user)->asProxy()->get(str_replace('https://', 'http://', $link));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_pages_and_error_pages_have_security_headers(): void
    {
        foreach (['/buy' => 200, '/nothing-here' => 404] as $url => $status) {
            $this->get($url)->assertStatus($status)
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
    }
}
