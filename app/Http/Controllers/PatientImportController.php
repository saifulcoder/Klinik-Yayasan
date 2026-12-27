<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Imports\PatientImport;
use App\Exports\PatientTemplateExport;
use Maatwebsite\Excel\Facades\Excel;

class PatientImportController extends Controller
{
    public function index()
    {
        return Inertia::render('Patients/Import');
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
            'type' => 'required|in:umum,santri,karyawan',
        ]);

        try {
            Excel::import(new PatientImport($request->type), $request->file('file'));
            return redirect()->back()->with('success', 'Data pasien berhasil diimport.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengimport data: ' . $e->getMessage());
        }
    }

    public function template(Request $request)
    {
        $type = $request->query('type', 'umum');
        if (!in_array($type, ['umum', 'santri', 'karyawan'])) {
            $type = 'umum';
        }

        $filename = 'Template_Import_Pasien_' . ucfirst($type) . '.xlsx';
        return Excel::download(new PatientTemplateExport($type), $filename);
    }
}
