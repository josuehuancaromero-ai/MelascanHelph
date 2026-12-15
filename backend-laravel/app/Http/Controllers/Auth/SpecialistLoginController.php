<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SpecialistLoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->destination(Auth::user()->role);
        }

        return view('auth.specialist-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        $key = 'specialist-login:'.strtolower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Demasiados intentos. Inténtalo nuevamente en '.RateLimiter::availableIn($key).' segundos.',
            ]);
        }

        $authenticated = Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'role' => 'doctor',
        ], $request->boolean('remember'));

        if (! $authenticated) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'email' => 'Credenciales inválidas o la cuenta no tiene acceso de especialista.',
            ]);
        }

        if (Auth::user()->status !== 'approved') {
            $status = Auth::user()->status;
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('specialist.login')
                ->withErrors([
                    'email' => $status === 'rejected'
                        ? 'La solicitud de acceso profesional fue rechazada. Comunícate con la administración.'
                        : 'Tu cuenta de especialista está pendiente de aprobación administrativa.',
                ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('specialist.dashboard'));
    }

    private function destination(string $role): RedirectResponse
    {
        abort_unless($role === 'doctor', 403, 'Cierra la sesión actual para ingresar como especialista.');

        return redirect()->route('specialist.dashboard');
    }
}
