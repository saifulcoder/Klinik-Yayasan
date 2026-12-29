<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicalRecord extends Model
{
    public const CONSCIOUSNESS_OPTIONS = [
        'compos_mentis' => ['label' => 'Compos Mentis (Sadar Penuh)', 'pcare_code' => '01'],
        'apatis' => ['label' => 'Apatis', 'pcare_code' => '01'],
        'somnolence' => ['label' => 'Somnolence (Mengantuk)', 'pcare_code' => '02'],
        'sopor' => ['label' => 'Sopor (Stupor)', 'pcare_code' => '03'],
        'coma' => ['label' => 'Coma', 'pcare_code' => '04'],
    ];

    public const DISCHARGE_STATUS_OPTIONS = [
        'pulang_sehat' => ['label' => 'Pulang / Sembuh', 'pcare_code' => '3'],
        'rawat_jalan' => ['label' => 'Berobat Jalan (Kontrol)', 'pcare_code' => '3'],
        'rujuk_fktl' => ['label' => 'Rujuk ke FKTL / RS', 'pcare_code' => '4'],
        'meninggal' => ['label' => 'Meninggal', 'pcare_code' => '1'],
    ];

    protected $fillable = [
        'visit_id',
        'patient_id',
        'doctor_id',
        'subjective',
        'objective',
        'assessment',
        'plan',
        'icd10_code',
        'icd10_description',
        'secondary_diagnoses',
        'icd9_procedures',
        'blood_pressure_systolic',
        'blood_pressure_diastolic',
        'heart_rate',
        'temperature',
        'weight',
        'height',
        'oxygen_saturation',
        'respiratory_rate',
        'consciousness',
        'gcs_eye',
        'gcs_verbal',
        'gcs_motor',
        'gcs_total',
        'bmi',
        'bmi_category',
        'allergy_notes',
        'physical_exam_notes',
        'follow_up_date',
        'follow_up_notes',
        'discharge_status',
        'satusehat_condition_id',
        'satusehat_synced_at',
    ];

    protected $casts = [
        'temperature' => 'decimal:1',
        'weight' => 'decimal:1',
        'height' => 'decimal:1',
        'bmi' => 'decimal:2',
        'secondary_diagnoses' => 'array',
        'icd9_procedures' => 'array',
        'follow_up_date' => 'date',
        'satusehat_synced_at' => 'datetime',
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

    public function getBloodPressureAttribute(): ?string
    {
        if ($this->blood_pressure_systolic && $this->blood_pressure_diastolic) {
            return "{$this->blood_pressure_systolic}/{$this->blood_pressure_diastolic}";
        }

        return null;
    }

    /**
     * Calculate BMI and Kemenkes RI / Asia-Pacific classification.
     *
     * @return array{bmi: ?float, bmi_category: ?string}
     */
    public static function calculateBmi(?float $weightKg, ?float $heightCm): array
    {
        if (! $weightKg || ! $heightCm || $weightKg <= 0 || $heightCm <= 0) {
            return ['bmi' => null, 'bmi_category' => null];
        }

        $heightM = $heightCm / 100;
        $bmi = round($weightKg / ($heightM * $heightM), 2);

        $category = match (true) {
            $bmi < 18.5 => 'Berat Badan Kurang',
            $bmi < 23.0 => 'Normal',
            $bmi < 25.0 => 'Berat Badan Berlebih',
            $bmi < 30.0 => 'Obesitas I',
            default => 'Obesitas II',
        };

        return [
            'bmi' => $bmi,
            'bmi_category' => $category,
        ];
    }

    public static function calculateGcsTotal(?int $eye, ?int $verbal, ?int $motor): ?int
    {
        if ($eye === null && $verbal === null && $motor === null) {
            return null;
        }

        if ($eye === null || $verbal === null || $motor === null) {
            return null;
        }

        return $eye + $verbal + $motor;
    }
}
