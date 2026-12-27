<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMutation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'medicine_stock_id',
        'clinic_id',
        'user_id',
        'type',
        'quantity_change',
        'quantity_before',
        'quantity_after',
        'reference_type',
        'reference_id',
        'notes',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function medicineStock(): BelongsTo
    {
        return $this->belongsTo(MedicineStock::class);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabel(): string
    {
        return match ($this->type) {
            'in' => 'Masuk',
            'out' => 'Keluar (Resep)',
            'adjustment' => 'Penyesuaian',
            'expired_disposal' => 'Disposal Kadaluarsa',
            default => $this->type,
        };
    }
}
