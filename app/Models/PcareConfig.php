<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PcareConfig extends Model
{
    protected $fillable = [
        'clinic_id',
        'is_enabled',
        'mode',
        'cons_id',
        'secret_key',
        'username',
        'password',
        'user_key',
        'app_code',
        'default_poli_code',
        'default_poli_name',
        'auto_sync_on_rme',
        'last_tested_at',
        'last_test_status',
        'last_test_message',
    ];

    protected $hidden = [
        'cons_id',
        'secret_key',
        'username',
        'password',
        'user_key',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'auto_sync_on_rme' => 'boolean',
        'cons_id' => 'encrypted',
        'secret_key' => 'encrypted',
        'username' => 'encrypted',
        'password' => 'encrypted',
        'user_key' => 'encrypted',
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
        return filled($this->cons_id)
            && filled($this->secret_key)
            && filled($this->username)
            && filled($this->password)
            && filled($this->user_key);
    }

    public function baseUrl(): string
    {
        $envKey = $this->mode === 'production' ? 'production' : 'dev';

        return rtrim((string) config("pcare.endpoints.{$envKey}"), '/');
    }

    public function toSafeArray(): array
    {
        return [
            'id' => $this->id,
            'clinic_id' => $this->clinic_id,
            'is_enabled' => (bool) $this->is_enabled,
            'mode' => $this->mode ?? 'mock',
            'app_code' => $this->app_code ?? '095',
            'default_poli_code' => $this->default_poli_code ?? '001',
            'default_poli_name' => $this->default_poli_name ?? 'POLI UMUM',
            'has_cons_id' => filled($this->cons_id),
            'has_secret_key' => filled($this->secret_key),
            'has_username' => filled($this->username),
            'has_password' => filled($this->password),
            'has_user_key' => filled($this->user_key),
            'auto_sync_on_rme' => (bool) $this->auto_sync_on_rme,
            'last_tested_at' => $this->last_tested_at?->toIso8601String(),
            'last_test_status' => $this->last_test_status,
            'last_test_message' => $this->last_test_message,
        ];
    }
}
