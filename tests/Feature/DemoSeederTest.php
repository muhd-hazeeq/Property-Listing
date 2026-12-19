<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Storage::fake('public');
    }

    public function test_local_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::where('is_admin', true)->count());
        $this->assertTrue(Hash::check('password', User::firstWhere('email', 'demo@example.com')->password));
        $this->assertSame(0, Listing::published()->doesntHave('images')->count());
        $image = Listing::published()->first()->images()->first();
        Storage::disk('public')->assertExists($image->path);

        // Running it again changes nothing.
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(4, User::count());
    }

    public function test_on_a_live_site_nobody_can_use_the_demo_accounts(): void
    {
        $this->app['env'] = 'production';

        // --force, because Laravel asks for confirmation in production.
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertGreaterThan(40, Listing::count());
        $this->assertSame(3, User::count());
        foreach (User::all() as $user) {
            $this->assertFalse($user->is_admin);
            $this->assertFalse(Hash::check('password', $user->password));
            $this->assertFalse($user->hasVerifiedEmail());
        }
    }
}
