<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMedicalRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowedRoles = collect($roles)
            ->flatMap(fn (string $role) => explode(',', $role))
            ->map(fn (string $role) => trim($role))
            ->all();

        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesión no autenticada. Por favor inicie sesión.',
                ], 401);
            }

            return redirect()->guest(route('login'));
        }

        if ($user->role === 'doctor' && $user->status !== 'approved') {
            auth()->logout();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'La cuenta de especialista no está aprobada.',
                ], 403);
            }

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('specialist.login')
                ->withErrors([
                    'email' => $user->status === 'rejected'
                        ? 'La solicitud de acceso profesional fue rechazada. Comunícate con la administración.'
                        : 'Tu cuenta de especialista está pendiente de aprobación administrativa.',
                ]);
        }

        if (! in_array($user->role, $allowedRoles, true)) {
            if (! $request->expectsJson()) {
                if ($user->role === 'admin') {
                    return redirect()->route('admin.secure.dashboard');
                }

                if ($user->role === 'doctor') {
                    return redirect()->route('specialist.dashboard');
                }

                if ($user->role === 'patient') {
                    return redirect()->route('dashboard');
                }
            }

            return response()->json([
                'message' => 'No tienes permisos para acceder a esta función médica.',
            ], 403);
        }

        return $next($request);
    }
}
