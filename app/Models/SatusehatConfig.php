<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatusehatConfig extends Model
{
    protected $fillable = [
        'clinic_id',
        'is_enabled',
        'mode',
        'organization_id',
        'location_id',
        'location_name',
        'client_id',
        'client_secret',
        'auto_sync_on_rme',
        'last_tested_at',
        'last_test_status',
        'last_test_message',
    ];

    protected $hidden = [
        'client_id',
        'client_secret',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'auto_sync_on_rme' => 'boolean',
        'client_id' => 'encrypted',
        'client_secret' => 'encrypted',
        'last_tested_at' => 'datetime',
    ];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function isMock(): bool
    {
        return ($this->mode ?? 'mock') === 'mock';
    }

    public function hasCredentials(): bool
    {
        return filled($this->organization_id) && filled($this->client_id) && filled($this->client_secret);
    }

    /**
     * @return array{auth: string, fhir: string}
     */
    public function endpoints(): array
    {
        $envKey = $this->mode === 'production' ? 'production' : 'staging';

        return config("satusehat.endpoints.{$envKey}");
    }

    public function toSafeArray(): array
    {
        return [
            'id' => $this->id,
            'clinic_id' => $this->clinic_id,
            'is_enabled' => (bool) $this->is_enabled,
            'mode' => $this->mode ?? 'mock',
            'organization_id' => $this->organization_id ?? '',
            'location_id' => $this->location_id ?? '',
            'location_name' => $this->location_name ?? '',
            'has_client_id' => filled($this->client_id),
            'has_client_secret' => filled($this->client_secret),
            'auto_sync_on_rme' => (bool) $this->auto_sync_on_rme,
            'last_tested_at' => $this->last_tested_at?->toIso8601String(),
            'last_test_status' => $this->last_test_status,
            'last_test_message' => $this->last_test_message,
        ];
    }
}
