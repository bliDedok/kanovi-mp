<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Autentikasi diperlukan untuk mengakses layanan ini.',
                ], 401);
            }

            return redirect()->route('login');
        }

        if (! $user->is_active || ! in_array($user->role, $roles, true)) {
            AuditLogger::log(
                $user,
                'auth.denied',
                'route',
                $request->path(),
                [
                    'method' => $request->method(),
                    'user_role' => $user->role,
                    'required_roles' => $roles,
                ]
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "Akses ditolak. Peran {$user->role} tidak memiliki wewenang untuk tindakan ini.",
                    'errors' => [
                        'authorization' => ['ROLE_NOT_ALLOWED'],
                    ],
                ], 403);
            }

            abort(403, "Akses ditolak untuk peran {$user->role}.");
        }

        return $next($request);
    }
}
