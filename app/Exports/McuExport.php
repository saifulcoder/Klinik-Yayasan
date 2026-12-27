<?php

namespace App\Exports;

use App\Models\EmployeeMcuStatus;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class McuExport implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize, WithStyles
{
    protected $filters;

    public function __construct(array $filters)
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $clinicId = $this->filters['clinic_id'];
        
        $query = \App\Models\Patient::where('patient_type', 'karyawan');
        
        $query->with(['employeeMcuStatuses' => function($q) use ($clinicId) {
            $q->where('clinic_id', $clinicId);
            
            if (!empty($this->filters['semester_id'])) {
                $q->where('semester_id', $this->filters['semester_id']);
            }

            if (!empty($this->filters['start_date'])) {
                $q->whereDate('created_at', '>=', $this->filters['start_date']);
            }

            if (!empty($this->filters['end_date'])) {
                $q->whereDate('created_at', '<=', $this->filters['end_date']);
            }
            
            $q->with('semester');
            $q->orderBy('created_at', 'desc');
        }]);

        return $query->orderBy('name', 'asc')->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Karyawan',
            'No. RM',
            'Semester',
            'TB (cm)',
            'BB (kg)',
            'Tensi (mmHg)',
            'Gula Darah',
            'Asam Urat',
            'Kolesterol',
            'Status Kesehatan',
            'Rekomendasi / Saran',
            'Tanggal Periksa'
        ];
    }

    /**
    * @param \App\Models\Patient $patient
    */
    public function map($patient): array
    {
        static $no = 1;
        
        // Ambil data MCU terbaru yang sesuai dengan filter
        $record = $patient->employeeMcuStatuses->first();

        $statusLabels = [
            'fit' => 'Fit',
            'fit_with_note' => 'Fit dengan Catatan',
            'unfit' => 'Unfit',
            'temporary_unfit' => 'Unfit Sementara',
        ];

        if ($record) {
            return [
                $no++,
                $patient->name,
                $patient->medical_record_number,
                $record->semester?->name,
                $record->height,
                $record->weight,
                $record->blood_pressure,
                $record->blood_sugar,
                $record->uric_acid,
                $record->cholesterol,
                $statusLabels[$record->status] ?? $record->status,
                $record->recommendation,
                $record->created_at->format('d/m/Y')
            ];
        } else {
            return [
                $no++,
                $patient->name,
                $patient->medical_record_number,
                '-', // Semester
                '-', // TB
                '-', // BB
                '-', // Tensi
                '-', // GDS
                '-', // AU
                '-', // Kolesterol
                'Belum MCU',
                '-', // Rekomendasi
                '-'  // Tanggal
            ];
        }
    }

    public function title(): string
    {
        return 'Hasil MCU Karyawan';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Style the first row as bold
            1 => ['font' => ['bold' => true]],
        ];
    }
}
