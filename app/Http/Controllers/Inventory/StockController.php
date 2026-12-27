<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\MedicineStock;
use App\Models\StockMutation;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use App\Exports\StockExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    /**
     * Export all stocks to Excel.
     */
    public function export()
    {
        $clinicId = session('active_clinic_id');
        if (!$clinicId) return back()->with('error', 'Klinik aktif belum dipilih.');

        $clinic = \App\Models\Clinic::find($clinicId);
        $clinicName = preg_replace('/[^A-Za-z0-9]/', '_', $clinic->name ?? 'Klinik');
        $filename = "Stok_Obat_" . $clinicName . "_" . date('Ymd_His') . ".xlsx";

        return Excel::download(new StockExport($clinicId), $filename);
    }

    /**
     * Display the clinic's medicine stocks and alerts.
     */
    public function index(Request $request)
    {
        $clinicId = session('active_clinic_id');
        if (!$clinicId) {
            return redirect()->route('dashboard')->with('error', 'Klinik aktif belum dipilih.');
        }

        $search = $request->input('search');
        $filter = $request->input('filter'); // all, low, expired, expiring_soon

        $query = MedicineStock::with(['medicine.category'])
            ->where('clinic_id', $clinicId);

        // Filters
        if ($filter) {
            switch ($filter) {
                case 'low':
                    $query->whereColumn('quantity', '<=', 'minimum_stock_limit');
                    break;
                case 'expired':
                    $query->whereDate('expiry_date', '<', Carbon::today());
                    break;
                case 'expiring_soon':
                    $query->whereDate('expiry_date', '>=', Carbon::today())
                          ->whereDate('expiry_date', '<=', Carbon::today()->addDays(30));
                    break;
            }
        }

        // Search
        if ($search) {
            $query->whereHas('medicine', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('generic_name', 'like', "%{$search}%");
            });
        }

        $stocks = $query->orderBy('expiry_date', 'asc')->paginate(20)->withQueryString();

        return Inertia::render('Inventory/Stock/Index', [
            'stocks' => $stocks,
            'filters' => [
                'search' => $search ?? '',
                'filter' => $filter ?? 'all',
            ],
            // Quick stats for alerts
            'stats' => [
                'low' => MedicineStock::where('clinic_id', $clinicId)->whereColumn('quantity', '<=', 'minimum_stock_limit')->count(),
                'expired' => MedicineStock::where('clinic_id', $clinicId)->whereDate('expiry_date', '<', Carbon::today())->count(),
                'expiring_soon' => MedicineStock::where('clinic_id', $clinicId)->whereDate('expiry_date', '>=', Carbon::today())->whereDate('expiry_date', '<=', Carbon::today()->addDays(30))->count(),
            ]
        ]);
    }

    /**
     * Define/Add a new stock for the clinic (Batch).
     */
    public function store(Request $request)
    {
        $clinicId = session('active_clinic_id');
        if (!$clinicId) return back()->with('error', 'Klinik aktif belum dipilih. Silakan pilih klinik terlebih dahulu.');

        $validated = $request->validate([
            'medicine_id' => 'required|exists:medicines,id',
            'batch_number' => 'nullable|string|max:100',
            'expiry_date' => 'required|date',
            'quantity' => 'required|integer|min:0',
            'minimum_stock_limit' => 'required|integer|min:1',
            'notes' => 'nullable|string'
        ]);

        // Auto-generate batch number if empty
        if (empty($validated['batch_number'])) {
            $dateCode = Carbon::now()->format('Ymd');
            $existingCount = MedicineStock::where('clinic_id', $clinicId)
                ->where('medicine_id', $validated['medicine_id'])
                ->where('batch_number', 'like', "BATCH-{$validated['medicine_id']}-{$dateCode}-%")
                ->count();
            $sequence = str_pad($existingCount + 1, 3, '0', STR_PAD_LEFT);
            $validated['batch_number'] = "BATCH-{$validated['medicine_id']}-{$dateCode}-{$sequence}";
        }

        DB::beginTransaction();
        try {
            // Finding existing stock with same medicine, clinic, batch, and expiry
            $query = MedicineStock::where('clinic_id', $clinicId)
                ->where('medicine_id', $validated['medicine_id'])
                ->where('expiry_date', $validated['expiry_date']);
            
            if (isset($validated['batch_number'])) {
                $query->where('batch_number', $validated['batch_number']);
            } else {
                $query->whereNull('batch_number');
            }

            $stock = $query->first();

            if (!$stock) {
                $stock = new MedicineStock();
                $stock->clinic_id = $clinicId;
                $stock->medicine_id = $validated['medicine_id'];
                $stock->batch_number = $validated['batch_number'] ?? null;
                $stock->expiry_date = $validated['expiry_date'];
                $stock->quantity = 0;
            }

            $isNew = !$stock->exists;
            $qtyBefore = $stock->quantity;
            $qtyChange = $validated['quantity'];

            $stock->quantity += $qtyChange;
            $stock->minimum_stock_limit = $validated['minimum_stock_limit'];
            $stock->save();

            // Record Mutation
            if ($qtyChange > 0) {
                StockMutation::create([
                    'medicine_stock_id' => $stock->id,
                    'clinic_id' => $clinicId,
                    'user_id' => auth()->id(),
                    'type' => 'in',
                    'quantity_change' => $qtyChange,
                    'quantity_before' => $qtyBefore,
                    'quantity_after' => $stock->quantity,
                    'reference_type' => 'manual_entry',
                    'notes' => $validated['notes'] ?? 'Penambahan stok manual',
                    'created_at' => now(),
                ]);
            }

            AuditLog::record(
                $isNew ? 'create' : 'update',
                'MedicineStock',
                $stock->id,
                $isNew ? null : ['quantity' => $qtyBefore],
                ['quantity' => $stock->quantity, 'batch' => $stock->batch_number],
                ($isNew ? "Menambah stok baru" : "Memperbarui stok") . " untuk obat ID: " . $stock->medicine_id
            );

            DB::commit();
            return back()->with('success', 'Stok obat berhasil ditambahkan.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Gagal simpan stok: " . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan stok: ' . $e->getMessage());
        }
    }

    /**
     * Adjust/Mutate existing stock directly
     */
    public function adjust(Request $request, MedicineStock $stock)
    {
        if ($stock->clinic_id !== session('active_clinic_id')) {
            return back()->with('error', 'Akses ditolak.');
        }

        $validated = $request->validate([
            'type' => ['required', Rule::in(['adjustment', 'expired_disposal'])],
            'quantity_change' => 'required|integer|not_in:0', // negative or positive
            'notes' => 'required|string|max:255',
        ]);

        $qtyChange = $validated['quantity_change'];

        if ($qtyChange < 0 && abs($qtyChange) > $stock->quantity) {
            return back()->with('error', 'Pengurangan melebihi stok yang ada.');
        }

        DB::beginTransaction();
        try {
            $qtyBefore = $stock->quantity;
            $stock->quantity += $qtyChange;
            $stock->save();

            StockMutation::create([
                'medicine_stock_id' => $stock->id,
                'clinic_id' => $stock->clinic_id,
                'user_id' => auth()->id(),
                'type' => $validated['type'],
                'quantity_change' => $qtyChange, // keep sign
                'quantity_before' => $qtyBefore,
                'quantity_after' => $stock->quantity,
                'reference_type' => 'manual_adjustment',
                'notes' => $validated['notes'],
                'created_at' => now(),
            ]);

            AuditLog::record(
                'update',
                'MedicineStock',
                $stock->id,
                ['quantity' => $qtyBefore],
                ['quantity' => $stock->quantity, 'note' => $validated['notes']]
            );

            DB::commit();
            return back()->with('success', 'Stok berhasil disesuaikan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyesuaikan stok: ' . $e->getMessage());
        }
    }
    /**
     * Display stock mutation history.
     */
    public function history(Request $request)
    {
        $clinicId = session('active_clinic_id');
        
        $history = StockMutation::with(['medicineStock.medicine', 'user'])
            ->where('clinic_id', $clinicId)
            ->when($request->search, function ($q, $s) {
                $q->whereHas('medicineStock.medicine', function ($mq) use ($s) {
                    $mq->where('name', 'like', "%{$s}%");
                });
            })
            ->when($request->type, fn($q, $t) => $q->where('type', $t))
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Inventory/Stock/History', [
            'history' => $history,
            'filters' => $request->only(['search', 'type']),
        ]);
    }

    /**
     * Display medicine stocks across other clinics.
     */
    public function otherClinics(Request $request)
    {
        $search = $request->input('search');
        $medicines = Medicine::with(['stocks.clinic'])
            ->where('is_active', true)
            ->when($search, function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('generic_name', 'like', "%{$search}%");
            })
            ->paginate(15)
            ->withQueryString();
        
        $clinics = \App\Models\Clinic::where('is_active', true)->get();

        return Inertia::render('Inventory/Stock/OtherClinics', [
            'medicines' => $medicines,
            'clinics' => $clinics,
            'filters' => $request->only(['search'])
        ]);
    }

    /**
     * Display medicine receipt log (Inbound mutations).
     */
    public function receipts(Request $request)
    {
        $clinicId = session('active_clinic_id');
        $receipts = StockMutation::with(['medicineStock.medicine', 'user'])
            ->where('clinic_id', $clinicId)
            ->whereIn('type', ['in'])
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Inventory/Stock/Receipts', [
            'receipts' => $receipts
        ]);
    }

    /**
     * Display basic stock report / summary.
     */
    public function reports(Request $request)
    {
        $clinicId = session('active_clinic_id');
        
        // Distribution by category
        $categoryData = MedicineStock::where('clinic_id', $clinicId)
            ->join('medicines', 'medicine_stocks.medicine_id', '=', 'medicines.id')
            ->join('medicine_categories', 'medicines.category_id', '=', 'medicine_categories.id')
            ->select('medicine_categories.name', DB::raw('count(*) as count'), DB::raw('sum(quantity) as total_qty'))
            ->groupBy('medicine_categories.name')
            ->get();

        // Stock alerts summary
        $alerts = [
            'low' => MedicineStock::where('clinic_id', $clinicId)->whereColumn('quantity', '<=', 'minimum_stock_limit')->count(),
            'expired' => MedicineStock::where('clinic_id', $clinicId)->whereDate('expiry_date', '<', Carbon::today())->count(),
            'expiring_soon' => MedicineStock::where('clinic_id', $clinicId)->whereDate('expiry_date', '>=', Carbon::today())->whereDate('expiry_date', '<=', Carbon::today()->addDays(30))->count(),
        ];

        return Inertia::render('Inventory/Stock/Reports', [
            'categoryData' => $categoryData,
            'alerts' => $alerts,
        ]);
    }
}
