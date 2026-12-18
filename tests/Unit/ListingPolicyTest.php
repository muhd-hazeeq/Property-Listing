<?php

namespace Tests\Unit;

use App\Models\Listing;
use App\Models\User;
use App\Policies\ListingPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A unit test: it checks ListingPolicy on its own, with plain model objects
 * that are never saved, so it needs no database or HTTP request and runs in
 * milliseconds. The feature tests check the same rules end to end.
 */
class ListingPolicyTest extends TestCase
{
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

    private function listingOwnedBy(int $userId): Listing
    {
        $listing = new Listing;
        $listing->user_id = $userId;

        return $listing;
    }

    public function test_anyone_including_guests_can_view_listings(): void
    {
        $listing = $this->listingOwnedBy(1);

        $this->assertTrue($this->policy->viewAny(null));
        $this->assertTrue($this->policy->view(null, $listing));
        $this->assertTrue($this->policy->view($this->user(2), $listing));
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
