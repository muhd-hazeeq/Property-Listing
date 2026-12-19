<?php

namespace Tests\Feature;

use App\Console\Commands\NotifySavedSearches;
use Illuminate\Foundation\Console\QueuedCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DailyTaskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['app.daily_task_token' => 'the-right-token']);
    }

    public function test_the_right_token_queues_the_search_alerts(): void
    {
        $this->withToken('the-right-token')->post('/tasks/daily')->assertStatus(202);

        Queue::assertPushed(QueuedCommand::class, fn ($job) => $job->displayName() === 'searches:notify');
        // The name in the controller is a real command.
        $this->assertSame('searches:notify', app(NotifySavedSearches::class)->getName());
    }

    public function test_anything_else_is_not_found(): void
    {
        $this->post('/tasks/daily')->assertNotFound();
        $this->withToken('wrong')->post('/tasks/daily')->assertNotFound();
        $this->withToken('the-right-token')->get('/tasks/daily')->assertStatus(405);

        Queue::assertNothingPushed();
    }

    public function test_it_is_off_without_a_token_in_the_settings(): void
    {
        config(['app.daily_task_token' => null]);
        $this->post('/tasks/daily')->assertNotFound();

        // An empty setting must not match an empty token.
        config(['app.daily_task_token' => '']);
        $this->withToken('')->post('/tasks/daily')->assertNotFound();

        Queue::assertNothingPushed();
    }

    public function test_it_has_no_session_and_a_limit(): void
    {
        $route = Route::getRoutes()->getByName('tasks.daily');
        // Without the "web" group there is no session and no CSRF check.
        $this->assertNotContains('web', app('router')->gatherRouteMiddleware($route));

        foreach (range(1, 10) as $ignored) {
            $this->withToken('wrong')->post('/tasks/daily')->assertNotFound()->assertCookieMissing(config('session.cookie'));
        }

        $this->withToken('the-right-token')->postJson('/tasks/daily')->assertTooManyRequests();
    }
}
