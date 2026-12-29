<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MedicineController extends Controller
{
    public function index(Request $request)
    {
        $medicines = Medicine::query()
            ->with('category:id,name')
            ->when($request->search, fn($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('generic_name', 'like', "%{$s}%");
            }))
            ->when($request->category_id, fn($q, $c) => $q->where('category_id', $c))
            ->when($request->form, fn($q, $f) => $q->where('form', $f))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('MasterData/Medicines/Index', [
            'medicines' => $medicines,
            'categories' => MedicineCategory::select('id', 'name')->orderBy('name')->get(),
            'filters' => $request->only('search', 'category_id', 'form'),
            'forms' => [
                ['value' => 'tablet', 'label' => 'Tablet'],
                ['value' => 'kapsul', 'label' => 'Kapsul'],
                ['value' => 'sirup', 'label' => 'Sirup'],
                ['value' => 'salep', 'label' => 'Salep'],
                ['value' => 'injeksi', 'label' => 'Injeksi'],
                ['value' => 'tetes', 'label' => 'Tetes'],
                ['value' => 'lainnya', 'label' => 'Lainnya'],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'generic_name' => 'nullable|string|max:255',
            'kfa_code' => 'nullable|string|max:64',
            'kfa_display' => 'nullable|string|max:255',
            'category_id' => 'nullable|exists:medicine_categories,id',
            'form' => ['required', Rule::in(['tablet', 'kapsul', 'sirup', 'salep', 'injeksi', 'tetes', 'lainnya'])],
            'strength' => 'nullable|string|max:255',
            'unit' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $medicine = Medicine::create($validated);
        AuditLog::record('create', 'Medicine', $medicine->id, null, $validated);

        return redirect()->back()->with('success', 'Obat berhasil ditambahkan.');
    }

    public function update(Request $request, Medicine $medicine)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'generic_name' => 'nullable|string|max:255',
            'kfa_code' => 'nullable|string|max:64',
            'kfa_display' => 'nullable|string|max:255',
            'category_id' => 'nullable|exists:medicine_categories,id',
            'form' => ['required', Rule::in(['tablet', 'kapsul', 'sirup', 'salep', 'injeksi', 'tetes', 'lainnya'])],
            'strength' => 'nullable|string|max:255',
            'unit' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $old = $medicine->toArray();
        $medicine->update($validated);
        AuditLog::record('update', 'Medicine', $medicine->id, $old, $validated);

        return redirect()->back()->with('success', 'Data obat berhasil diperbarui.');
    }

    public function destroy(Medicine $medicine)
    {
        if ($medicine->stocks()->exists()) {
            return redirect()->back()->with('error', 'Obat tidak dapat dihapus karena masih memiliki stok.');
        }

        $old = $medicine->toArray();
        $medicine->delete();
        AuditLog::record('delete', 'Medicine', $medicine->id, $old);

        return redirect()->back()->with('success', 'Obat berhasil dihapus.');
    }
}
