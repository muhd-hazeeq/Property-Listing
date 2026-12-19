<?php

namespace App\Models;

use App\Notifications\ConfirmEmail;
use App\Notifications\ResetPasswordLink;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// is_admin and suspended_at are deliberately not fillable, so no form can
// set them.
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
// MustVerifyEmail makes Laravel email a confirmation link after registration
// and gives the "verified" middleware something to check.
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        // Deleting an account permanently deletes all its listings, including
        // soft-deleted ones, through Eloquent so uploaded image files are
        // cleaned up too (see Listing::booted()).
        static::deleting(function (User $user) {
            $user->listings()->withTrashed()->get()->each->forceDelete();
        });
    }

    // Laravel calls these two to send its account emails. Ours do the same
    // through the queue.
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new ConfirmEmail);
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordLink($token));
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    // Listings this user saved with the heart button. belongsToMany goes
    // through the favourites pivot table; withTimestamps fills its
    // created_at, so the Saved page can sort by when each was saved.
    public function favourites(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class, 'favourites')->withTimestamps();
    }

    public function savedSearches(): HasMany
    {
        return $this->hasMany(SavedSearch::class);
    }

    // Enquiries this user has sent about other people's listings.
    public function sentEnquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class, 'sender_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'suspended_at' => 'datetime',
        ];
    }
}
