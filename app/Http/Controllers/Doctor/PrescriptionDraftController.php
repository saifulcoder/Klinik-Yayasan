<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Medicine;
use App\Models\MedicalRecord;
use App\Models\Visit;
use App\Models\MedicineStock;
use App\Models\StockMutation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PrescriptionDraftController extends Controller
{
    /**
     * Create or edit a prescription draft from a medical record/visit view.
     */
    public function store(Request $request, Visit $visit)
    {
        // Must belong to active clinic
        if ($visit->clinic_id !== session('active_clinic_id')) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string',
            'dispense_directly' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.instructions' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.medicine_stock_id' => 'nullable|exists:medicine_stocks,id',
        ]);

        $medicalRecord = MedicalRecord::firstOrCreate(
            ['visit_id' => $visit->id],
            [
                'patient_id' => $visit->patient_id,
                'doctor_id' => $visit->doctor_id ?? 1,
            ]
        );

        DB::beginTransaction();
        try {
            $prescription = Prescription::firstOrNew([
                'visit_id' => $visit->id,
            ]);

            $isNew = !$prescription->exists;
            $dispenseDirectly = $request->input('dispense_directly', false);

            if ($isNew) {
                // Ensure doctor_id exists
                $doctorId = $visit->doctor_id;
                if (!$doctorId && auth()->user()->role === 'doctor' && auth()->user()->doctor) {
                    $doctorId = auth()->user()->doctor->id;
                }

                $prescription->fill([
                    'clinic_id' => $visit->clinic_id,
                    'patient_id' => $visit->patient_id,
                    'doctor_id' => $doctorId ?? 1,
                    'medical_record_id' => $medicalRecord->id,
                    'prescription_number' => Prescription::generatePrescriptionNumber($visit->clinic_id),
                    'status' => $dispenseDirectly ? 'finalized' : 'draft',
                ]);
            } else {
                if ($prescription->status !== 'draft') {
                    return response()->json(['success' => false, 'message' => 'Resep sudah diproses oleh apotek dan tidak dapat diubah.'], 400);
                }
                if ($dispenseDirectly) {
                    $prescription->status = 'finalized';
                }
            }

            $prescription->notes = $validated['notes'] ?? $prescription->notes;
            $prescription->save();

            // Sync items (Delete old ones and recreate for simplicity)
            $prescription->items()->delete();

            foreach ($validated['items'] as $itemData) {
                $pItem = PrescriptionItem::create([
                    'prescription_id' => $prescription->id,
                    'medicine_id' => $itemData['medicine_id'],
                    'quantity' => $itemData['quantity'],
                    'instructions' => $itemData['instructions'],
                ]);

                // If direct dispense, handle stock deduction (FEFO - First Expired First Out)
                if ($dispenseDirectly) {
                    $remainingToDeduct = $itemData['quantity'];
                    
                    // If a specific batch was chosen, prioritize it
                    $query = MedicineStock::where('clinic_id', $visit->clinic_id)
                        ->where('medicine_id', $itemData['medicine_id'])
                        ->where('quantity', '>', 0)
                        ->where('expiry_date', '>', Carbon::today());

                    if (!empty($itemData['medicine_stock_id'])) {
                        $stocks = $query->where('id', $itemData['medicine_stock_id'])->get();
                    } else {
                        $stocks = $query->orderBy('expiry_date', 'asc')->get();
                    }
                    
                    if ($stocks->sum('quantity') < $remainingToDeduct) {
                        throw new \Exception("Stok tidak mencukupi untuk obat: " . Medicine::find($itemData['medicine_id'])->name);
                    }

                    foreach ($stocks as $stock) {
                        if ($remainingToDeduct <= 0) break;

                        $deduct = min($stock->quantity, $remainingToDeduct);
                        
                        $qtyBefore = $stock->quantity;
                        $stock->quantity -= $deduct;
                        $stock->save();

                        // Link the first stock (or arguably we should handle multiple?) 
                        // For the item record, we link the last one or create separate items?
                        // Usually prescription_items links to ONE medicine_stock_id.
                        // If one medicine comes from multiple batches, we'll just link the last used one for now or keep it null.
                        $pItem->medicine_stock_id = $stock->id;
                        $pItem->save();

                        StockMutation::create([
                            'medicine_stock_id' => $stock->id,
                            'clinic_id' => $visit->clinic_id,
                            'user_id' => auth()->id(),
                            'type' => 'out',
                            'quantity_change' => -$deduct,
                            'quantity_before' => $qtyBefore,
                            'quantity_after' => $stock->quantity,
                            'reference_type' => 'prescription',
                            'reference_id' => $prescription->id,
                            'notes' => 'Pemberian langsung oleh Dokter. Resep No: ' . $prescription->prescription_number,
                            'created_at' => now(),
                        ]);

                        $remainingToDeduct -= $deduct;
                    }
                }
            }

            DB::commit();

            $msg = $dispenseDirectly 
                ? 'Obat berhasil diberikan langsung dan stok telah dikurangi.' 
                : 'Resep berhasil ' . ($isNew ? 'ditambahkan' : 'diperbarui') . ' dan dikirim ke apotek.';

            return response()->json([
                'success' => true, 
                'message' => $msg,
                'prescription' => $prescription->load('items.medicine')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
             return response()->json(['success' => false, 'message' => 'Gagal menyimpan resep: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get available medicines for doctor's autocomplete
     */
    public function searchMedicines(Request $request)
    {
        $search = $request->query('q');
        $clinicId = session('active_clinic_id');

        $query = Medicine::with(['stocks' => function($q) use ($clinicId) {
                $q->where('clinic_id', $clinicId)
                  ->where('expiry_date', '>', now());
            }])
            ->where('is_active', true);

        if ($search) {
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('generic_name', 'like', "%{$search}%");
        }

        $medicines = $query->limit(20)->get()->map(function($m) {
            $totalStock = $m->stocks->sum('quantity');
            return [
                'id' => $m->id,
                'name' => $m->name,
                'generic_name' => $m->generic_name,
                'form' => $m->form,
                'unit' => $m->unit,
                'available_stock' => $totalStock
            ];
        });

        return response()->json($medicines);
    }

    /**
     * Get available batches for a specific medicine in the current clinic
     */
    public function getBatches(Request $request, Medicine $medicine)
    {
        $clinicId = session('active_clinic_id');
        
        $batches = MedicineStock::where('medicine_id', $medicine->id)
            ->where('clinic_id', $clinicId)
            ->where('quantity', '>', 0)
            ->where('expiry_date', '>', now())
            ->orderBy('expiry_date', 'asc')
            ->get(['id', 'batch_number', 'expiry_date', 'quantity']);

        return response()->json($batches);
    }
}
