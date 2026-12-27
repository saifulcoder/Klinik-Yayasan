<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class MedicineStock extends Model
{
    protected $fillable = [
        'medicine_id',
        'clinic_id',
        'batch_number',
        'expiry_date',
        'quantity',
        'minimum_stock_limit',
    ];

    protected $casts = [
        'expiry_date' => 'date',
    ];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(StockMutation::class);
    }

    // ── Stock Alert Helpers ──

    public function isExpired(): bool
    {
        return $this->expiry_date->isPast();
    }

    public function daysUntilExpiry(): int
    {
        return (int) Carbon::now()->diffInDays($this->expiry_date, false);
    }

    public function isCriticalExpiry(): bool
    {
        $days = $this->daysUntilExpiry();
        return $days > 0 && $days <= 7;
    }

    public function isExpiringSoon(): bool
    {
        $days = $this->daysUntilExpiry();
        return $days > 7 && $days <= 30;
    }

    public function isBelowMinimum(): bool
    {
        return $this->quantity <= $this->minimum_stock_limit;
    }

    public function isOutOfStock(): bool
    {
        return $this->quantity <= 0;
    }
}
