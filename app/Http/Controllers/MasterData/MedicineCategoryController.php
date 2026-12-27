<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\MedicineCategory;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MedicineCategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = MedicineCategory::query()
            ->withCount('medicines')
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('MasterData/MedicineCategories/Index', [
            'categories' => $categories,
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:medicine_categories',
            'description' => 'nullable|string',
        ]);

        $category = MedicineCategory::create($validated);
        AuditLog::record('create', 'MedicineCategory', $category->id, null, $validated);

        return redirect()->back()->with('success', 'Kategori obat berhasil ditambahkan.');
    }

    public function update(Request $request, MedicineCategory $medicineCategory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:medicine_categories,name,' . $medicineCategory->id,
            'description' => 'nullable|string',
        ]);

        $old = $medicineCategory->toArray();
        $medicineCategory->update($validated);
        AuditLog::record('update', 'MedicineCategory', $medicineCategory->id, $old, $validated);

        return redirect()->back()->with('success', 'Kategori obat berhasil diperbarui.');
    }

    public function destroy(MedicineCategory $medicineCategory)
    {
        if ($medicineCategory->medicines()->exists()) {
            return redirect()->back()->with('error', 'Kategori tidak dapat dihapus karena masih memiliki obat.');
        }

        $old = $medicineCategory->toArray();
        $medicineCategory->delete();
        AuditLog::record('delete', 'MedicineCategory', $medicineCategory->id, $old);

        return redirect()->back()->with('success', 'Kategori obat berhasil dihapus.');
    }
}
