<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientEmployeeDetail extends Model
{
    protected $fillable = [
        'patient_id',
        'employee_id',
        'position',
        'department',
        'join_date',
    ];

    protected $casts = [
        'join_date' => 'date',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
