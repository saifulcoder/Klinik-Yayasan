<?php

namespace App\Exports;

use App\Models\MedicineStock;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Carbon\Carbon;

class StockExport implements FromCollection, WithHeadings, WithMapping, WithTitle, ShouldAutoSize, WithStyles
{
    protected $clinicId;

    public function __construct($clinicId)
    {
        $this->clinicId = $clinicId;
    }

    public function collection()
    {
        $clinicId = $this->clinicId;
        
        // Get all active medicines
        return \App\Models\Medicine::with(['category', 'stocks' => function($q) use ($clinicId) {
                $q->where('clinic_id', $clinicId);
            }])
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Obat',
            'Kategori',
            'No. Batch',
            'Satuan',
            'Stok Saat Ini',
            'Limit Minimum',
            'Tanggal Kedaluwarsa',
            'Status Stok'
        ];
    }

    /**
    * @param \App\Models\Medicine $medicine
    */
    public function map($medicine): array
    {
        static $no = 1;
        $rows = [];

        // Jika obat memiliki data stok/batch di klinik ini
        if ($medicine->stocks->isNotEmpty()) {
            foreach ($medicine->stocks as $stock) {
                $status = 'Normal';
                if ($stock->quantity <= 0) {
                    $status = 'Habis';
                } elseif ($stock->expiry_date->isPast()) {
                    $status = 'Kedaluwarsa';
                } elseif ($stock->quantity <= $stock->minimum_stock_limit) {
                    $status = 'Stok Tipis';
                } elseif ($stock->expiry_date->diffInDays(Carbon::today()) <= 30) {
                    $status = 'Hampir Kedaluwarsa';
                }

                $rows[] = [
                    $no++,
                    $medicine->name,
                    $medicine->category?->name ?? '-',
                    $stock->batch_number ?? '-',
                    $medicine->unit,
                    $stock->quantity,
                    $stock->minimum_stock_limit,
                    $stock->expiry_date->format('d/m/Y'),
                    $status
                ];
            }
        } else {
            // Jika obat belum pernah diinput stoknya di klinik ini
            $rows[] = [
                $no++,
                $medicine->name,
                $medicine->category?->name ?? '-',
                '-', // No. Batch
                $medicine->unit,
                0,   // Stok
                '-', // Limit
                '-', // ED
                'Habis / Belum Ada Stok'
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Stok Obat Klinik';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
