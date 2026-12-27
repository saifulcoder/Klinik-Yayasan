<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeMcuStatus extends Model
{
    protected $table = 'employee_mcu_status';

    protected $fillable = [
        'clinic_id',
        'examined_by_user_id',
        'patient_id',
        'semester_id',
        'height',
        'weight',
        'blood_pressure',
        'blood_sugar',
        'uric_acid',
        'cholesterol',
        'blood_type',
        'physical_exam_summary',
        'recommendation',
        'status',
        'scheduled_date',
        'completed_date',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'completed_date' => 'date',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(McuSemester::class, 'semester_id');
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function examinedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examined_by_user_id');
    }

    public function mcuRecord(): BelongsTo
    {
        return $this->belongsTo(McuRecord::class);
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Belum MCU',
            'scheduled' => 'Dijadwalkan',
            'completed' => 'Sudah MCU',
            default => $this->status,
        };
    }
}
