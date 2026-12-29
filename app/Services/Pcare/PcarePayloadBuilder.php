<?php

namespace App\Services\Pcare;

use App\Models\MedicalRecord;
use App\Models\PcareConfig;
use App\Models\Visit;

class PcarePayloadBuilder
{
    public function buildPendaftaran(Visit $visit, PcareConfig $config, string $noKartu): array
    {
        $record = $visit->medicalRecord;
        $patient = $visit->patient;
        $dateStr = ($visit->visit_date ?? now())->format('d-m-Y');

        return [
            'kdProviderPeserta' => $patient?->bpjs_provider_code ?: '0114U001',
            'tglDaftar' => $dateStr,
            'noKartu' => $noKartu,
            'kdPoli' => $config->default_poli_code ?: '001',
            'keluhan' => $visit->chief_complaint ?: ($record?->subjective ?: 'Konsultasi umum'),
            'kunjSakit' => true,
            'sistole' => (int) ($record?->blood_pressure_systolic ?: 0),
            'diastole' => (int) ($record?->blood_pressure_diastolic ?: 0),
            'beratBadan' => (float) ($record?->weight ?: 0),
            'tinggiBadan' => (float) ($record?->height ?: 0),
            'respRate' => (int) ($record?->respiratory_rate ?: 0),
            'lingkarPerut' => 0,
            'heartRate' => (int) ($record?->heart_rate ?: 0),
            'rujukBalik' => 0,
            'kdTkp' => '10', // 10 = Rawat Jalan Tingkat Pertama (RJTP)
        ];
    }

    public function buildKunjungan(Visit $visit, MedicalRecord $record, PcareConfig $config, string $noKartu): array
    {
        $consciousnessMap = MedicalRecord::CONSCIOUSNESS_OPTIONS;
        $dischargeMap = MedicalRecord::DISCHARGE_STATUS_OPTIONS;

        $kdSadar = $consciousnessMap[$record->consciousness ?? 'compos_mentis']['pcare_code'] ?? '01';
        $kdStatusPulang = $dischargeMap[$record->discharge_status ?? 'pulang_sehat']['pcare_code'] ?? '3';

        $secondary = array_values($record->secondary_diagnoses ?? []);
        $kdDiag2 = $secondary[0]['code'] ?? null;
        $kdDiag3 = $secondary[1]['code'] ?? null;

        return [
            'noKunjungan' => $visit->pcare_no_kunjungan,
            'noKartu' => $noKartu,
            'tglDaftar' => ($visit->visit_date ?? now())->format('d-m-Y'),
            'kdPoli' => $config->default_poli_code ?: '001',
            'keluhan' => $record->subjective ?: ($visit->chief_complaint ?: 'Konsultasi umum'),
            'kdSadar' => $kdSadar,
            'sistole' => (int) ($record->blood_pressure_systolic ?: 0),
            'diastole' => (int) ($record->blood_pressure_diastolic ?: 0),
            'beratBadan' => (float) ($record->weight ?: 0),
            'tinggiBadan' => (float) ($record->height ?: 0),
            'respRate' => (int) ($record->respiratory_rate ?: 0),
            'heartRate' => (int) ($record->heart_rate ?: 0),
            'lingkarPerut' => 0,
            'kdStatusPulang' => $kdStatusPulang,
            'tglPulang' => ($visit->visit_date ?? now())->format('d-m-Y'),
            'kdDokter' => $visit->doctor?->pcare_doctor_code ?: 'DR001',
            'kdDiag1' => $record->icd10_code ?: null,
            'kdDiag2' => $kdDiag2,
            'kdDiag3' => $kdDiag3,
            'kdPoliRujukInternal' => null,
            'rujukLanjut' => null,
            'kdTacc' => 0,
            'alasanTacc' => null,
            'anamnesa' => $record->subjective ?: '',
            'alergiMakan' => '00',
            'alergiUdara' => '00',
            'alergiObat' => '00',
            'kdPrognosa' => '01',
            'terapiObat' => $record->plan ?: '',
            'terapiNonObat' => $record->follow_up_notes ?: '',
            'bmhp' => '',
            'suhu' => (string) ($record->temperature ?: '36.5'),
        ];
    }
}
