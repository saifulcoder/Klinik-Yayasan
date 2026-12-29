<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    protected $fillable = [
        'medical_record_number',
        'name',
        'nik',
        'bpjs_number',
        'ihs_number',
        'bpjs_status',
        'bpjs_provider_code',
        'bpjs_provider_name',
        'bpjs_checked_at',
        'date_of_birth',
        'gender',
        'blood_type',
        'allergies',
        'phone',
        'emergency_phone',
        'address',
        'rt',
        'rw',
        'kelurahan',
        'kecamatan',
        'city',
        'patient_type',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'bpjs_checked_at' => 'datetime',
    ];

    public function santriDetail(): HasOne
    {
        return $this->hasOne(PatientSantriDetail::class);
    }

    public function employeeDetail(): HasOne
    {
        return $this->hasOne(PatientEmployeeDetail::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function mcuRecords(): HasMany
    {
        return $this->hasMany(McuRecord::class);
    }

    public function employeeMcuStatuses(): HasMany
    {
        return $this->hasMany(EmployeeMcuStatus::class);
    }

    // ── Helpers ──

    public function isUmum(): bool
    {
        return $this->patient_type === 'umum';
    }

    public function isSantri(): bool
    {
        return $this->patient_type === 'santri';
    }

    public function isKaryawan(): bool
    {
        return $this->patient_type === 'karyawan';
    }

    public function getPatientTypeLabel(): string
    {
        return match ($this->patient_type) {
            'umum' => 'Umum',
            'santri' => 'Santri',
            'karyawan' => 'Karyawan',
            default => $this->patient_type,
        };
    }

    /**
     * Generate the next medical record number.
     */
    public static function generateMedicalRecordNumber(): string
    {
        $prefix = 'RM-' . date('Ym');
        $last = static::where('medical_record_number', 'like', $prefix . '%')
            ->orderBy('medical_record_number', 'desc')
            ->first();

        if ($last) {
            $lastNumber = (int) substr($last->medical_record_number, -4);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
