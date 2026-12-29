<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends Model
{
    protected $fillable = [
        'name',
        'generic_name',
        'kfa_code',
        'kfa_display',
        'category_id',
        'form',
        'strength',
        'unit',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MedicineCategory::class, 'category_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(MedicineStock::class);
    }

    public function prescriptionItems(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }

    public function getFormLabel(): string
    {
        return match ($this->form) {
            'tablet' => 'Tablet',
            'kapsul' => 'Kapsul',
            'sirup' => 'Sirup',
            'salep' => 'Salep',
            'injeksi' => 'Injeksi',
            'tetes' => 'Tetes',
            'lainnya' => 'Lainnya',
            default => $this->form,
        };
    }
}
