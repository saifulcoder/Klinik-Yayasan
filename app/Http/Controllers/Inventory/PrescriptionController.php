<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Medicine;
use App\Models\MedicineStock;
use App\Models\StockMutation;
use App\Models\MedicalRecord;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PrescriptionController extends Controller
{
    /**
     * Display a listing of prescriptions (for pharmacy).
     */
    public function index(Request $request)
    {
        $clinicId = session('active_clinic_id');
        if (!$clinicId) {
            return redirect()->route('dashboard')->with('error', 'Klinik aktif belum dipilih.');
        }

        $search = $request->input('search');

        $query = Prescription::with(['patient', 'doctor.user'])
            ->where('clinic_id', $clinicId);

        if ($search) {
            $query->whereHas('patient', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('medical_record_number', 'like', "%{$search}%");
            })->orWhere('prescription_number', 'like', "%{$search}%");
        }

        // Show pending / draft first
        $prescriptions = $query->orderByRaw("FIELD(status, 'draft', 'finalized') ASC")
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Inventory/Prescription/Index', [
            'prescriptions' => $prescriptions,
            'filters' => [
                'search' => $search ?? '',
            ]
        ]);
    }

    /**
     * Show the form for editing/processing the prescription.
     */
    public function edit(Prescription $prescription)
    {
        if ($prescription->clinic_id !== session('active_clinic_id')) {
            return redirect()->route('inventory.prescriptions.index')->with('error', 'Akses ditolak.');
        }

        $prescription->load(['patient', 'doctor.user', 'items.medicine', 'items.medicineStock.medicine']);

        // Only get active medicines that have stock > 0 in this clinic
        $availableStocks = MedicineStock::with('medicine')
            ->where('clinic_id', $prescription->clinic_id)
            ->where('quantity', '>', 0)
            ->where('expiry_date', '>', Carbon::today())
            ->get()
            ->map(function($stock) {
                return [
                    'id' => $stock->id,
                    'medicine_id' => $stock->medicine_id,
                    'medicine_name' => $stock->medicine->name,
                    'batch_number' => $stock->batch_number,
                    'expiry_date' => $stock->expiry_date->format('Y-m-d'),
                    'quantity' => $stock->quantity,
                    'unit' => $stock->medicine->unit,
                ];
            });

        return Inertia::render('Inventory/Prescription/Edit', [
            'prescription' => $prescription,
            'availableStocks' => $availableStocks,
        ]);
    }

    /**
     * Update the prescription status and process stock deduction.
     */
    public function finalize(Request $request, Prescription $prescription)
    {
        if ($prescription->clinic_id !== session('active_clinic_id')) {
            return back()->with('error', 'Akses ditolak.');
        }

        if ($prescription->status === 'finalized') {
            return back()->with('error', 'Resep ini sudah diproses dan diselesaikan.');
        }

        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:prescription_items,id',
            'items.*.medicine_stock_id' => 'required|exists:medicine_stocks,id',
            'items.*.quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string'
        ]);

        DB::beginTransaction();
        try {
            foreach ($validated['items'] as $itemData) {
                $item = PrescriptionItem::find($itemData['id']);
                
                // Ensure the item belongs to this prescription
                if ($item->prescription_id !== $prescription->id) {
                    throw new \Exception("Item resep tidak valid.");
                }

                $stock = MedicineStock::lockForUpdate()->find($itemData['medicine_stock_id']);
                
                // Check stock validity
                if (!$stock || $stock->clinic_id !== $prescription->clinic_id || $stock->quantity < $itemData['quantity']) {
                    throw new \Exception("Stok tidak mencukupi atau tidak valid untuk obat: " . optional($item->medicine)->name);
                }

                // Update item with selected stock and finalized quantity
                $item->medicine_stock_id = $itemData['medicine_stock_id'];
                $item->quantity = $itemData['quantity'];
                $item->save();

                $qtyBefore = $stock->quantity;
                $stock->quantity -= $itemData['quantity'];
                $stock->save();

                // Record Mutation
                StockMutation::create([
                    'medicine_stock_id' => $stock->id,
                    'clinic_id' => $stock->clinic_id,
                    'user_id' => auth()->id(),
                    'type' => 'out',
                    'quantity_change' => -$itemData['quantity'],
                    'quantity_before' => $qtyBefore,
                    'quantity_after' => $stock->quantity,
                    'reference_type' => 'prescription',
                    'reference_id' => $prescription->id,
                    'notes' => 'Pengeluaran resep no: ' . $prescription->prescription_number,
                    'created_at' => now(),
                ]);
            }

            // Update prescription status
            $prescription->status = 'finalized';
            $prescription->notes = $validated['notes'] ?? $prescription->notes;
            $prescription->save();

            DB::commit();
            return redirect()->route('inventory.prescriptions.index')->with('success', 'Resep berhasil diproses dan stok telah dikurangi.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses resep: ' . $e->getMessage());
        }
    }
}
