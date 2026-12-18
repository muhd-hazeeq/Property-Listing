<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Listing extends Model
{
    use HasFactory;

    // user_id is deliberately not fillable: the owner is set from the
    // logged-in user, never from form input.
    protected $fillable = ['beds', 'baths', 'area', 'city', 'code', 'street', 'street_nr', 'price'];

    protected static function booted(): void
    {
        // Delete images one by one through Eloquent so each image's file is
        // removed from disk (a database cascade alone would only drop rows).
        static::deleting(function (Listing $listing) {
            $listing->images->each->delete();
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class);
    }
}
