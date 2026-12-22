<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /** How long a pending order holds its keys. */
    private const HOLD_MINUTES = 10;

    public function expiresAt(): CarbonInterface
    {
        return $this->created_at->copy()->addMinutes(self::HOLD_MINUTES);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
