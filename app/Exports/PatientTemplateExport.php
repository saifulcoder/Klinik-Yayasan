<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PatientTemplateExport implements FromArray, WithHeadings
{
    protected $type;

    public function __construct($type)
    {
        $this->type = $type;
    }

    public function array(): array
    {
        if ($this->type === 'santri') {
            return [
                ['Ahmad Dahlan', '2010-05-12', 'Laki-laki', 'O', '3320210001000001', '0001234567890', '08123456789', 'Jl. Merdeka No 1', '123456', '7A', 'Kamar 1'],
            ];
        } elseif ($this->type === 'karyawan') {
             return [
                ['Budi Santoso', '1985-11-20', 'Laki-laki', 'AB', '3320210002000002', '0001234567891', '08123456790', 'Jl. Sudirman No 2', 'KRY-001', 'Guru', 'Pendidikan'],
            ];
        } else {
             return [
                ['Siti Aminah', '1990-01-01', 'Perempuan', 'B', '3320210003000003', '0001234567892', '08123456791', 'Jl. Gatot Subroto No 3'],
            ];
        }
    }

    public function headings(): array
    {
        $base = ['Nama', 'Tanggal Lahir', 'Jenis Kelamin', 'Golongan Darah', 'NIK', 'No BPJS', 'No HP', 'Alamat'];
        
        if ($this->type === 'santri') {
            return array_merge($base, ['NIS', 'Kelas', 'Kamar Asrama']);
        } elseif ($this->type === 'karyawan') {
            return array_merge($base, ['ID Karyawan', 'Jabatan', 'Departemen']);
        }
        
        return $base;
    }
}
