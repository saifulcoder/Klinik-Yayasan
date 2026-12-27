<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ClinicController extends Controller
{
    public function index(Request $request)
    {
        $clinics = Clinic::query()
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('MasterData/Clinics/Index', [
            'clinics' => $clinics,
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'is_active' => 'boolean',
        ]);

        $clinic = Clinic::create($validated);

        AuditLog::record('create', 'Clinic', $clinic->id, null, $validated);

        return redirect()->back()->with('success', 'Klinik berhasil ditambahkan.');
    }

    public function update(Request $request, Clinic $clinic)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'is_active' => 'boolean',
        ]);

        $old = $clinic->toArray();
        $clinic->update($validated);

        AuditLog::record('update', 'Clinic', $clinic->id, $old, $validated);

        return redirect()->back()->with('success', 'Data klinik berhasil diperbarui.');
    }

    public function destroy(Clinic $clinic)
    {
        $old = $clinic->toArray();
        $clinic->delete();

        AuditLog::record('delete', 'Clinic', $clinic->id, $old);

        return redirect()->back()->with('success', 'Klinik berhasil dihapus.');
    }
}
