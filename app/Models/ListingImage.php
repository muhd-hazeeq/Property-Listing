<?php

namespace App\Models;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ListingImage extends Model
{
    protected $fillable = ['path', 'position', 'card_path', 'large_path', 'preview_path'];

    // URLs sent to the frontend with every image:
    // src = the full-size photo, card_src = a small copy for listing cards
    // and thumbnails, large_src = a big copy for the listing page.
    protected $appends = ['src', 'card_src', 'large_src'];

    // The storage paths are internal; the frontend only needs the URLs.
    protected $hidden = ['path', 'card_path', 'large_path', 'preview_path'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    // Chosen with PHOTO_DISK in .env (see config/filesystems.php).
    public static function disk(): Filesystem
    {
        return Storage::disk(config('filesystems.photos'));
    }

    protected static function booted(): void
    {
        // Whenever an image row is deleted through Eloquent, remove its files
        // too, so the disk doesn't fill up with orphaned uploads.
        static::deleted(function (ListingImage $image) {
            self::disk()->delete(array_filter([
                $image->path, $image->card_path, $image->large_path, $image->preview_path,
            ]));
        });
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    protected function src(): Attribute
    {
        return Attribute::get(fn () => $this->url($this->path));
    }

    // Until the copies have been made (or if making them failed), the
    // original is used, so a photo is never missing.
    protected function cardSrc(): Attribute
    {
        return Attribute::get(fn () => $this->url($this->card_path ?? $this->path));
    }

    protected function largeSrc(): Attribute
    {
        return Attribute::get(fn () => $this->url($this->large_path ?? $this->path));
    }

    // For link previews (see LinkPreview). Not sent to Vue, and no fallback:
    // the other copies are the wrong shape or format for chat apps.
    public function previewUrl(): ?string
    {
        return $this->preview_path ? url($this->url($this->preview_path)) : null;
    }

    private function url(string $path): string
    {
        return self::disk()->url($path);
    }
}
