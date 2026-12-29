<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Visit extends Model
{
    protected $fillable = [
        'clinic_id',
        'patient_id',
        'doctor_id',
        'visit_date',
        'queue_number',
        'status',
        'satusehat_encounter_id',
        'satusehat_synced_at',
        'pcare_no_urut',
        'pcare_no_kunjungan',
        'pcare_synced_at',
        'visit_type',
        'chief_complaint',
        'created_by',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'satusehat_synced_at' => 'datetime',
        'pcare_synced_at' => 'datetime',
    ];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class);
    }

    public function prescription(): HasOne
    {
        return $this->hasOne(Prescription::class);
    }

    public function mcuRecord(): HasOne
    {
        return $this->hasOne(McuRecord::class);
    }

    // ── Status Helpers ──

    public function isWaiting(): bool
    {
        return $this->status === 'waiting';
    }

    public function isCalled(): bool
    {
        return $this->status === 'called';
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    public function isDone(): bool
    {
        return $this->status === 'done';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isMcu(): bool
    {
        return $this->visit_type === 'mcu';
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'waiting' => 'Menunggu',
            'called' => 'Dipanggil',
            'in_progress' => 'Sedang Diperiksa',
            'done' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => $this->status,
        };
    }

    /**
     * Generate next queue number for a clinic on a given date.
     */
    public static function generateQueueNumber(int $clinicId, string $date): int
    {
        $lastQueue = static::where('clinic_id', $clinicId)
            ->where('visit_date', $date)
            ->max('queue_number');

        return ($lastQueue ?? 0) + 1;
    }
}
