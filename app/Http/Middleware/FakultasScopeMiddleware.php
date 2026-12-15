<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FakultasScopeMiddleware
{
    /**
     * Handle an incoming request.
     * 
     * This middleware ensures that faculty-level admins can only access
     * data within their assigned faculty.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        // Superadmin bypasses all restrictions
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Scope data for Kaprodi
        if ($user->role === 'kaprodi' && $user->dosen?->prodi_id) {
            $request->merge([
                'prodi_scope' => $user->dosen->prodi_id,
                'prodi_scoped' => true,
            ]);
        }

        return $next($request);
    }
}
