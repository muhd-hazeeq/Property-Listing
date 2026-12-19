<?php

namespace Tests\Unit;

use App\Models\Listing;
use App\Models\User;
use App\Policies\ListingPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A unit test: it checks ListingPolicy on its own, with plain model objects
 * that are never saved, and makes no HTTP requests. The (empty) database is
 * there because viewing a listing checks whether its owner is suspended. The feature tests check the
 * same rules end to end.
 */
class ListingPolicyTest extends TestCase
{
    use RefreshDatabase;

    private ListingPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new ListingPolicy;
    }

    private function user(int $id): User
    {
        $user = new User;
        $user->id = $id;

        return $user;
    }

    // A live (published) listing unless $published is false.
    private function listingOwnedBy(int $userId, bool $published = true): Listing
    {
        $listing = new Listing;
        $listing->user_id = $userId;
        $listing->published_at = $published ? now() : null;

        return $listing;
    }

    public function test_anyone_including_guests_can_view_live_listings(): void
    {
        $listing = $this->listingOwnedBy(1);

        $this->assertTrue($this->policy->viewAny(null));
        $this->assertTrue($this->policy->view(null, $listing));
        $this->assertTrue($this->policy->view($this->user(2), $listing));
    }

    public function test_only_the_owner_can_view_a_draft(): void
    {
        $draft = $this->listingOwnedBy(1, published: false);

        $this->assertTrue($this->policy->view($this->user(1), $draft));
        $this->assertFalse($this->policy->view($this->user(2), $draft));
        $this->assertFalse($this->policy->view(null, $draft));
    }

    public function test_drafts_cannot_be_saved_or_enquired_about(): void
    {
        $draft = $this->listingOwnedBy(1, published: false);

        $this->assertFalse($this->policy->favourite($this->user(2), $draft));
        $this->assertFalse($this->policy->enquire($this->user(2), $draft));
        $this->assertTrue($this->policy->favourite($this->user(2), $this->listingOwnedBy(1)));
    }

    public function test_any_user_can_create_a_listing(): void
    {
        $this->assertTrue($this->policy->create($this->user(1)));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function ownerOnlyAbilities(): array
    {
        return [
            'update' => ['update'],
            'delete' => ['delete'],
            'restore' => ['restore'],
            'forceDelete' => ['forceDelete'],
        ];
    }

    #[DataProvider('ownerOnlyAbilities')]
    public function test_only_the_owner_has_the_ability(string $ability): void
    {
        $listing = $this->listingOwnedBy(1);

        $this->assertTrue($this->policy->{$ability}($this->user(1), $listing));
        $this->assertFalse($this->policy->{$ability}($this->user(2), $listing));
    }
}
