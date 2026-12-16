<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        $user = Auth::user();
        $userRole = $user->effectiveRole();

        // Check if user has the required role
        $hasAccess = match ($role) {
            'admin' => in_array($userRole, ['superadmin', 'admin'], true),
            // Hanya lihat untuk BAAK (PMB, Tahun Akademik).
            'pmb_viewer' => in_array($userRole, ['superadmin', 'admin', 'baak'], true),
            'academic_admin' => in_array($userRole, ['superadmin', 'baak'], true),
            'academic_manager' => in_array($userRole, ['superadmin', 'kaprodi', 'baak'], true),
            'course_manager' => in_array($userRole, ['superadmin', 'kaprodi', 'baak'], true),
            'academic_observer' => in_array($userRole, ['superadmin', 'kaprodi'], true),
            'elearning_observer' => in_array($userRole, ['superadmin', 'kaprodi'], true),
            'grade_manager' => in_array($userRole, ['superadmin', 'baak'], true),
            'temporary_document_manager' => in_array($userRole, ['superadmin', 'baak'], true),
            'keuangan' => in_array($userRole, ['superadmin', 'admin_keuangan'], true),
            'superadmin' => $userRole === 'superadmin',
            default => $userRole === $role,
        };

        if (! $hasAccess) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized.'], 403);
            }
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
