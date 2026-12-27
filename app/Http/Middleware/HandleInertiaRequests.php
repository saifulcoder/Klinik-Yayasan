<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),

            'auth' => fn () => $request->user() ? [
                'user' => [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role,
                    'role_label' => $request->user()->getRoleLabel(),
                    'avatar' => $request->user()->avatar,
                    'phone' => $request->user()->phone,
                    'clinic_id' => $request->user()->clinic_id,
                    'clinic' => $request->user()->clinic ? [
                        'id' => $request->user()->clinic->id,
                        'name' => $request->user()->clinic->name,
                    ] : null,
                    'has_global_access' => $request->user()->hasGlobalAccess(),
                ],
                'active_clinic_id' => session('active_clinic_id'),
                'active_clinic' => session('active_clinic_id') ? \App\Models\Clinic::find(session('active_clinic_id')) : null,
                'available_clinics' => $request->user()->hasGlobalAccess()
                    ? \App\Models\Clinic::where('is_active', true)->get()
                    : ($request->user()->clinic ? collect([$request->user()->clinic]) : collect([])),
            ] : null,

            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
            ],

            'app' => [
                'name' => config('app.name'),
            ],
        ];
    }
}
