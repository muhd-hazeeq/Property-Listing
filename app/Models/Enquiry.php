<?php

namespace App\Models;

use Database\Factories\EnquiryFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A message from someone interested in a listing to its owner.
 */
class Enquiry extends Model
{
    /** @use HasFactory<EnquiryFactory> */
    use HasFactory;

    protected $fillable = ['message', 'phone'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function listing(): BelongsTo
    {
        // withTrashed: an enquiry stays readable after the listing is
        // soft-deleted.
        return $this->belongsTo(Listing::class)->withTrashed();
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * Enquiries about any listing owned by this user: their inbox.
     * Used as Enquiry::receivedBy($user)->...
     */
    #[Scope]
    protected function receivedBy(Builder $query, User $owner): void
    {
        $query->whereHas('listing', fn (Builder $listing) => $listing->where('user_id', $owner->id));
    }

    #[Scope]
    protected function unread(Builder $query): void
    {
        $query->whereNull('read_at');
    }
}
