<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// The code is what the buyer pays for, so it must be asked for explicitly and never leaks into JSON.
#[Hidden(['code'])]
class DigitalKey extends Model
{
    protected function casts(): array
    {
        return ['reserved_until' => 'datetime'];
    }

    /** Keys a buyer can get now. Reservations expire lazily, so an old one counts as free. */
    public function scopeAvailable(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('status', 'free')
            ->orWhere(fn (Builder $q) => $q->where('status', 'reserved')->where('reserved_until', '<', now())));
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
