<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ListingImage extends Model
{
    protected $fillable = ['path'];

    // Adds "src" (the public URL) whenever an image is sent to the frontend.
    protected $appends = ['src'];

    protected static function booted(): void
    {
        // Whenever an image row is deleted through Eloquent, remove its file
        // too, so the disk doesn't fill up with orphaned uploads.
        static::deleted(function (ListingImage $image) {
            Storage::disk('public')->delete($image->path);
        });
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    protected function src(): Attribute
    {
        return Attribute::get(fn () => Storage::disk('public')->url($this->path));
    }
}
