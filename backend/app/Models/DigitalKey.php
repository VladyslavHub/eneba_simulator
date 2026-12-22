<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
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

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
