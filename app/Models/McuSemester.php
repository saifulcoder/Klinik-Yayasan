<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class McuSemester extends Model
{
    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function mcuRecords(): HasMany
    {
        return $this->hasMany(McuRecord::class, 'semester_id');
    }

    public function employeeMcuStatuses(): HasMany
    {
        return $this->hasMany(EmployeeMcuStatus::class, 'semester_id');
    }

    public static function getActiveSemester(): ?self
    {
        return static::where('is_active', true)->first();
    }
}
