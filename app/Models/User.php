<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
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

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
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
        ];
    }
}
