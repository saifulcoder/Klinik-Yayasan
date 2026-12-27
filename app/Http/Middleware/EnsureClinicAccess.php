<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClinicAccess
{
    /**
     * Ensure non-global users can only access data from their assigned clinic.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            // Bind the active clinic ID from session for use in Global Scopes / queries
            $activeClinicId = session('active_clinic_id') ?? $user->clinic_id;
            
            if ($activeClinicId) {
                app()->instance('current_clinic_id', $activeClinicId);
            }
        }

        return $next($request);
    }
}
