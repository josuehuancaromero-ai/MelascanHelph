<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminLoginController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            if ($request->user()->role === 'admin') {
                return redirect()->route('admin.secure.dashboard');
            }

            return $this->rejectCurrentSession($request);
        }

        return view('auth.admin-login');
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()) {
            if ($request->user()->role === 'admin') {
                return redirect()->route('admin.secure.dashboard');
            }

            return $this->rejectCurrentSession($request);
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        $key = 'admin-login:'.hash('sha256', strtolower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Demasiados intentos. Inténtalo nuevamente en '.RateLimiter::availableIn($key).' segundos.',
            ]);
        }

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => 'Credenciales no válidas para el portal administrativo.',
            ]);
        }

        if (Auth::user()->role !== 'admin') {
            RateLimiter::hit($key, 60);

            return $this->rejectCurrentSession($request);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.secure.dashboard'));
    }

    private function rejectCurrentSession(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.secure.login')
            ->withErrors(['email' => 'La sesión actual no tiene acceso administrativo y se cerró.']);
    }
}
