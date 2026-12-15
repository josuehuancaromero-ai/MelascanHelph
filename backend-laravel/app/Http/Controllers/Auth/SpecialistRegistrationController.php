<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SpecialistRegistrationController extends Controller
{
    public function create(): View
    {
        $this->ensureRegistrationEnabled();

        return view('auth.specialist-register', [
            'requiresRegistrationCode' => filled(config('services.specialist_registration_code')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureRegistrationEnabled();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'medical_license_number' => ['required', 'string', 'max:80', Rule::unique('users', 'medical_license_number')],
            'professional_specialty' => ['required', 'string', 'max:120'],
            'professional_phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($this->registrationCodeRequired()) {
            $key = 'specialist-registration:'.$request->ip();

            if (RateLimiter::tooManyAttempts($key, 5)) {
                throw ValidationException::withMessages([
                    'registration_code' => 'Demasiados intentos. Inténtalo nuevamente en '.RateLimiter::availableIn($key).' segundos.',
                ]);
            }

            $providedCode = $request->string('registration_code')->toString();
            $registrationCode = (string) config('services.specialist_registration_code');

            if (! hash_equals($registrationCode, $providedCode)) {
                RateLimiter::hit($key, 600);
                throw ValidationException::withMessages([
                    'registration_code' => 'El código de invitación no es válido.',
                ]);
            }

            RateLimiter::clear($key);
        }

        $user = User::create($data);
        $user->forceFill([
            'role' => 'doctor',
            'status' => 'pending',
        ])->save();

        return redirect()
            ->route('specialist.login')
            ->with('status', 'Tu solicitud fue recibida. Podrás ingresar al portal cuando un administrador apruebe tu cuenta.');
    }

    private function ensureRegistrationEnabled(): void
    {
        abort_unless(
            (config('app.env') === 'local' && config('services.specialist_self_registration'))
                || $this->registrationCodeRequired(),
            404
        );
    }

    private function registrationCodeRequired(): bool
    {
        return filled(config('services.specialist_registration_code'));
    }
}
