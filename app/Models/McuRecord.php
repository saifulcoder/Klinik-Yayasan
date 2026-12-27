<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class McuRecord extends Model
{
    protected $fillable = [
        'visit_id',
        'patient_id',
        'doctor_id',
        'semester_id',
        'physical_examination_notes',
        'blood_pressure',
        'heart_rate',
        'weight',
        'height',
        'bmi',
        'blood_sugar',
        'cholesterol',
        'vision_left',
        'vision_right',
        'hearing_notes',
        'general_conclusion',
    ];

    protected $casts = [
        'weight' => 'decimal:1',
        'height' => 'decimal:1',
        'bmi' => 'decimal:1',
        'blood_sugar' => 'decimal:2',
        'cholesterol' => 'decimal:2',
    ];

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(McuSemester::class, 'semester_id');
    }
}
