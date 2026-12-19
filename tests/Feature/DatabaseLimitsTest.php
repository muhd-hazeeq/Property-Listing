<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Values at or past the limits of the database columns. SQLite accepts almost
 * anything; PostgreSQL answers with an error. CI runs these on both, and
 * checkQueries() applies PostgreSQL's rules to what SQLite is sent.
 */
class DatabaseLimitsTest extends TestCase
{
    use RefreshDatabase;

    private array $problems = [];

    private function checkQueries(): void
    {
        DB::listen(function (QueryExecuted $query) {
            foreach ($query->bindings as $value) {
                // beds and baths are smallint, the other filters integer.
                $max = preg_match('/"(beds|baths)" >= /', $query->sql) && is_int($value) ? 32767 : 2147483647;

                if (is_int($value) && abs($value) > $max) {
                    $this->problems[] = "{$value} is out of range";
                }
                if (is_string($value) && (! mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0"))) {
                    $this->problems[] = 'invalid text';
                }
                if ($value === 'abc') {
                    $this->problems[] = 'text used as an id';
                }
            }
        });
    }

    public function test_the_largest_allowed_listing_can_be_saved(): void
    {
        $data = Arr::only(Listing::factory()->make(['user_id' => null])->attributesToArray(), [
            'listing_type', 'property_type', 'title', 'description', 'street_nr', 'street', 'code', 'city', 'state',
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('listing.store'), [...$data, 'beds' => 20, 'baths' => 20, 'area' => 50000, 'price' => 50000000])
            ->assertSessionHasNoErrors();

        $this->assertSame(50000, (int) Listing::sole()->area);
    }

    public static function oddSearches(): array
    {
        return [
            'huge number' => ['price_from=99999999999999999999'],
            'exponent' => ['area_to=1e300'],
            'huge bedrooms' => ['beds=70000'],
            'huge bathrooms' => ['baths=70000'],
            'negative' => ['price_to=-99999999999'],
            'huge page' => ['page=9223372036854775807'],
            'null byte in keywords' => ['q=condo%00'],
            'null byte in town' => ['city=ban%00gsar'],
            'broken text' => ['q=%FF%FE&city=%FF'],
        ];
    }

    #[DataProvider('oddSearches')]
    public function test_odd_searches_do_not_cause_an_error(string $query): void
    {
        Listing::factory()->create();
        $this->checkQueries();

        $this->get("/buy?{$query}")->assertOk();
        $this->get("/buy?view=map&{$query}")->assertOk();
        $this->assertSame([], $this->problems);
    }

    public function test_odd_admin_searches_do_not_cause_an_error(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->checkQueries();

        $this->get('/admin/listings?q=%00%FF')->assertOk();
        $this->get('/admin/users?q=%00%FF')->assertOk();
        $this->assertSame([], $this->problems);
    }

    public function test_ids_that_are_not_numbers_are_not_found(): void
    {
        $this->checkQueries();
        $this->get('/listing/abc')->assertNotFound();
        $this->get('/listing/99999999999999999999999')->assertNotFound();
        $this->get('/listing/1%20or%201=1')->assertNotFound();

        $this->actingAs(User::factory()->create());
        $this->get('/listing/abc/edit')->assertNotFound();
        $this->get('/listing/create')->assertOk();
        $this->assertSame([], $this->problems);
    }
}
