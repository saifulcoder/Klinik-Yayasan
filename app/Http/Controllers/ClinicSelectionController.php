<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Inertia\Inertia;

class ClinicSelectionController extends Controller
{
    /**
     * Show the clinic selection page.
     */
    public function show()
    {
        $user = auth()->user();
        
        $clinics = $user->hasGlobalAccess() 
            ? \App\Models\Clinic::where('is_active', true)->get()
            : ($user->clinic ? collect([$user->clinic]) : collect([]));

        return Inertia::render('Auth/SelectClinic', [
            'clinics' => $clinics
        ]);
    }

    /**
     * Set the active clinic session.
     */
    public function set(Request $request)
    {
        $validated = $request->validate([
            'clinic_id' => 'required|exists:clinics,id',
        ]);

        // Simpan ke session
        session(['active_clinic_id' => $validated['clinic_id']]);
        session()->save(); // Pastikan session tersimpan

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Klinik aktif berhasil diatur'
            ]);
        }

        return back()->with('success', 'Klinik aktif berhasil diatur.');
    }
}
