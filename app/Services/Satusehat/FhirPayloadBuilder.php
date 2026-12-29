<?php

namespace App\Services\Satusehat;

use App\Models\MedicalRecord;
use App\Models\SatusehatConfig;
use App\Models\Visit;

class FhirPayloadBuilder
{
    public function buildEncounter(
        Visit $visit,
        SatusehatConfig $config,
        string $patientIhs,
        ?string $practitionerIhs = null
    ): array {
        $orgId = $config->organization_id ?: 'ORG-MOCK';
        $locationId = $config->location_id ?: 'LOC-MOCK';
        $locationName = $config->location_name ?: ($visit->clinic?->name ?? 'Poli Umum');
        $startTime = ($visit->created_at ?? $visit->visit_date ?? now())->toIso8601String();
        $endTime = ($visit->medicalRecord?->updated_at ?? now())->toIso8601String();
        $status = match ($visit->status) {
            'done' => 'finished',
            'in_progress', 'called' => 'in-progress',
            default => 'arrived',
        };

        $payload = [
            'resourceType' => 'Encounter',
            'identifier' => [
                [
                    'system' => "http://sys-ids.kemkes.go.id/encounter/{$orgId}",
                    'value' => "VISIT-{$visit->clinic_id}-{$visit->id}",
                ],
            ],
            'status' => $status,
            'class' => [
                'system' => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                'code' => 'AMB',
                'display' => 'ambulatory',
            ],
            'subject' => [
                'reference' => "Patient/{$patientIhs}",
                'display' => $visit->patient?->name ?? 'Pasien',
            ],
            'period' => [
                'start' => $startTime,
                'end' => $endTime,
            ],
            'location' => [
                [
                    'location' => [
                        'reference' => "Location/{$locationId}",
                        'display' => $locationName,
                    ],
                ],
            ],
            'statusHistory' => [
                [
                    'status' => 'arrived',
                    'period' => ['start' => $startTime, 'end' => $endTime],
                ],
                [
                    'status' => $status,
                    'period' => ['start' => $startTime, 'end' => $endTime],
                ],
            ],
            'serviceProvider' => [
                'reference' => "Organization/{$orgId}",
            ],
        ];

        if ($practitionerIhs) {
            $payload['participant'] = [
                [
                    'type' => [
                        [
                            'coding' => [
                                [
                                    'system' => 'http://terminology.hl7.org/CodeSystem/v3-ParticipationType',
                                    'code' => 'ATND',
                                    'display' => 'attender',
                                ],
                            ],
                        ],
                    ],
                    'individual' => [
                        'reference' => "Practitioner/{$practitionerIhs}",
                        'display' => $visit->doctor?->user?->name ?? 'Dokter',
                    ],
                ],
            ];
        }

        return $payload;
    }

    public function buildCondition(
        Visit $visit,
        string $patientIhs,
        string $encounterId,
        string $code,
        string $description
    ): array {
        return [
            'resourceType' => 'Condition',
            'clinicalStatus' => [
                'coding' => [
                    [
                        'system' => 'http://terminology.hl7.org/CodeSystem/condition-clinical',
                        'code' => 'active',
                        'display' => 'Active',
                    ],
                ],
            ],
            'category' => [
                [
                    'coding' => [
                        [
                            'system' => 'http://terminology.hl7.org/CodeSystem/condition-category',
                            'code' => 'encounter-diagnosis',
                            'display' => 'Encounter Diagnosis',
                        ],
                    ],
                ],
            ],
            'code' => [
                'coding' => [
                    [
                        'system' => 'http://hl7.org/fhir/sid/icd-10',
                        'code' => strtoupper(trim($code)),
                        'display' => trim($description),
                    ],
                ],
            ],
            'subject' => [
                'reference' => "Patient/{$patientIhs}",
                'display' => $visit->patient?->name ?? 'Pasien',
            ],
            'encounter' => [
                'reference' => "Encounter/{$encounterId}",
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildVitalObservations(
        MedicalRecord $record,
        Visit $visit,
        string $patientIhs,
        string $encounterId,
        ?string $practitionerIhs = null
    ): array {
        $loincMap = config('satusehat.loinc', []);
        $effectiveAt = ($record->updated_at ?? now())->toIso8601String();

        $values = [
            'systolic' => $record->blood_pressure_systolic,
            'diastolic' => $record->blood_pressure_diastolic,
            'heart_rate' => $record->heart_rate,
            'respiratory_rate' => $record->respiratory_rate,
            'temperature' => $record->temperature !== null ? (float) $record->temperature : null,
            'oxygen_saturation' => $record->oxygen_saturation,
            'weight' => $record->weight !== null ? (float) $record->weight : null,
            'height' => $record->height !== null ? (float) $record->height : null,
            'bmi' => $record->bmi !== null ? (float) $record->bmi : null,
        ];

        $observations = [];
        foreach ($values as $key => $val) {
            if ($val === null || $val === '' || ! isset($loincMap[$key])) {
                continue;
            }
            $meta = $loincMap[$key];
            $obs = [
                'resourceType' => 'Observation',
                'status' => 'final',
                'category' => [
                    [
                        'coding' => [
                            [
                                'system' => 'http://terminology.hl7.org/CodeSystem/observation-category',
                                'code' => 'vital-signs',
                                'display' => 'Vital Signs',
                            ],
                        ],
                    ],
                ],
                'code' => [
                    'coding' => [
                        [
                            'system' => 'http://loinc.org',
                            'code' => $meta['code'],
                            'display' => $meta['display'],
                        ],
                    ],
                ],
                'subject' => [
                    'reference' => "Patient/{$patientIhs}",
                ],
                'encounter' => [
                    'reference' => "Encounter/{$encounterId}",
                ],
                'effectiveDateTime' => $effectiveAt,
                'valueQuantity' => [
                    'value' => $val,
                    'unit' => $meta['unit'],
                    'system' => 'http://unitsofmeasure.org',
                    'code' => $meta['ucum'],
                ],
            ];

            if ($practitionerIhs) {
                $obs['performer'] = [
                    ['reference' => "Practitioner/{$practitionerIhs}"],
                ];
            }

            $observations[] = $obs;
        }

        return $observations;
    }

    public function buildProcedure(
        array $procedure,
        Visit $visit,
        string $patientIhs,
        ?string $practitionerIhs,
        string $encounterId
    ): array {
        $effectiveAt = ($visit->medicalRecord?->updated_at ?? now())->toIso8601String();

        $payload = [
            'resourceType' => 'Procedure',
            'status' => 'completed',
            'code' => [
                'coding' => [
                    [
                        'system' => 'http://hl7.org/fhir/sid/icd-9-cm',
                        'code' => trim((string) ($procedure['code'] ?? '')),
                        'display' => trim((string) ($procedure['description'] ?? '')),
                    ],
                ],
            ],
            'subject' => [
                'reference' => "Patient/{$patientIhs}",
                'display' => $visit->patient?->name ?? 'Pasien',
            ],
            'encounter' => [
                'reference' => "Encounter/{$encounterId}",
            ],
            'performedDateTime' => $effectiveAt,
        ];

        if ($practitionerIhs) {
            $payload['performer'] = [
                [
                    'actor' => [
                        'reference' => "Practitioner/{$practitionerIhs}",
                        'display' => $visit->doctor?->user?->name ?? 'Dokter',
                    ],
                ],
            ];
        }

        if (! empty($procedure['notes'])) {
            $payload['note'] = [['text' => trim((string) $procedure['notes'])]];
        }

        return $payload;
    }
}
