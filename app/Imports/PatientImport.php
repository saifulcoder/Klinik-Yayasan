<?php

namespace App\Imports;

use App\Models\Patient;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PatientImport implements ToModel, WithHeadingRow
{
    protected $type;

    public function __construct($type)
    {
        $this->type = $type;
    }

    public function model(array $row)
    {
        // Validation for required fields based on name and date of birth
        if (empty($row['nama']) || empty($row['tanggal_lahir'])) {
            return null;
        }

        try {
            $dob = $row['tanggal_lahir'];
            if (is_numeric($dob)) {
                $dob = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($dob)->format('Y-m-d');
            } else {
                $dob = Carbon::parse($dob)->format('Y-m-d');
            }
        } catch (\Exception $e) {
            return null;
        }

        $patient = Patient::where('name', $row['nama'])
            ->where('date_of_birth', $dob)
            ->first();

        // Avoid duplication
        if ($patient) {
            return null;
        }

        DB::beginTransaction();
        try {
            // Mapping Jenis Kelamin
            $gender = null;
            if (!empty($row['jenis_kelamin'])) {
                $jk = strtolower(trim($row['jenis_kelamin']));
                if (in_array($jk, ['l', 'lk', 'laki', 'laki-laki', 'pria'])) {
                    $gender = 'L';
                } elseif (in_array($jk, ['p', 'pr', 'perempuan', 'wanita'])) {
                    $gender = 'P';
                }
            }

            $patient = Patient::create([
                'medical_record_number' => Patient::generateMedicalRecordNumber(),
                'patient_type' => $this->type,
                'name' => $row['nama'],
                'nik' => $row['nik'] ?? null,
                'bpjs_number' => $row['no_bpjs'] ?? null,
                'date_of_birth' => $dob,
                'gender' => $gender,
                'blood_type' => $row['golongan_darah'] ?? null,
                'phone' => $row['no_hp'] ?? null,
                'address' => $row['alamat'] ?? null,
            ]);

            if ($this->type === 'santri') {
                $patient->santriDetail()->create([
                    'nis' => $row['nis'] ?? null,
                    'class_level' => $row['kelas'] ?? null,
                    'dormitory_room' => $row['kamar_asrama'] ?? null,
                ]);
            } elseif ($this->type === 'karyawan') {
                $patient->employeeDetail()->create([
                    'employee_id' => $row['id_karyawan'] ?? null,
                    'position' => $row['jabatan'] ?? null,
                    'department' => $row['departemen'] ?? null,
                ]);
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Patient Import Error: '.$e->getMessage());
        }

        return null;
    }
}
