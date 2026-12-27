<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSelectedClinic
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Kita biarkan request lewat, pengecekan wajib pilih klinik 
        // akan ditangani oleh Modal di AppLayout (Frontend) 
        // agar sesuai permintaan user menggunakan Modal.
        
        return $next($request);
    }
}
