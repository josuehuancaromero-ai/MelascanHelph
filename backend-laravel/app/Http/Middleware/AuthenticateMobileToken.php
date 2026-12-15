<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateMobileToken
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $plainToken = $request->bearerToken();
        if (! $plainToken) {
            return response()->json([
                'message' => 'Token de autenticación requerido. Inicia sesión nuevamente.',
            ], 401);
        }

        $tokenRecord = ApiToken::findValid($plainToken);
        if (! $tokenRecord || ! $tokenRecord->user) {
            return response()->json([
                'message' => 'Sesión expirada o token inválido.',
            ], 401);
        }

        $user = $tokenRecord->user;

        if ($user->role === 'doctor' && $user->status !== 'approved') {
            return response()->json([
                'message' => $user->status === 'rejected'
                    ? 'Tu cuenta profesional fue rechazada por la administración.'
                    : 'Tu cuenta de especialista aún está pendiente de aprobación administrativa.',
            ], 403);
        }

        if (! empty($roles)) {
            $allowed = collect($roles)
                ->flatMap(fn (string $r) => explode(',', $r))
                ->map(fn (string $r) => trim($r))
                ->all();

            if (! in_array($user->role, $allowed, true)) {
                return response()->json([
                    'message' => 'No tienes permisos para acceder a este recurso.',
                ], 403);
            }
        }

        $tokenRecord->forceFill(['last_used_at' => now()])->save();

        $request->attributes->set('api_token_record', $tokenRecord);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
