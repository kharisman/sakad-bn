<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memaksa user yang masih memakai password awal untuk menggantinya
 * sebelum bisa membuka halaman lain.
 */
class EnsurePasswordChanged
{
    private const ALLOWED_ROUTES = ['password.force', 'password.force.update', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password && ! $request->routeIs(...self::ALLOWED_ROUTES)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Anda wajib mengganti password terlebih dahulu.'], 403);
            }

            return redirect()->route('password.force');
        }

        return $next($request);
    }
}
