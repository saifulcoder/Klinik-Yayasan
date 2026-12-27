<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientSantriDetail extends Model
{
    protected $fillable = [
        'patient_id',
        'nis',
        'class_level',
        'school_name',
        'dormitory_room',
        'hometown',
        'parent_phone',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
