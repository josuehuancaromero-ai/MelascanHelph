<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Medical\Patient;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class MobileAuthFlowController extends Controller
{
    // =========================================================================
    // 1. GOOGLE OAUTH 2.0 NATIVO PARA iOS (ASWebAuthenticationSession)
    // =========================================================================

    public function googleRedirect(Request $request): Response|RedirectResponse
    {
        $role = $request->query('role') === 'doctor' ? 'doctor' : 'patient';
        $state = Str::random(40);

        Cache::put("mobile_google_state:{$state}", [
            'role' => $role,
        ], now()->addMinutes(10));

        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));

        if ($clientId !== '' && $clientSecret !== '') {
            $redirectUri = config('services.google.redirect') ?: url('/api/v1/mobile/oauth/google/callback');
            $query = http_build_query([
                'client_id' => $clientId,
                'redirect_uri' => $redirectUri,
                'response_type' => 'code',
                'scope' => 'openid email profile',
                'state' => $state,
                'prompt' => 'select_account',
            ]);

            return redirect()->away("https://accounts.google.com/o/oauth2/v2/auth?{$query}");
        }

        if (! config('app.debug')) {
            return $this->redirectToAppScheme($role, [
                'error' => 'El acceso con Google aún no está configurado en el servidor.',
            ]);
        }

        // Modo desarrollo local interactivo cuando GOOGLE_CLIENT_ID aún no está definido en .env
        $roleTitle = $role === 'doctor' ? 'Melascan Médico' : 'Melascan Paciente';
        $sampleEmail = $role === 'doctor' ? 'especialista@melascan.com' : 'paciente.google@gmail.com';
        $sampleName = $role === 'doctor' ? 'Dr. Especialista Melascan' : 'Paciente Melascan';
        $actionUrl = url('/api/v1/mobile/oauth/google/dev-complete');
        $callbackUrl = url('/api/v1/mobile/oauth/google/callback');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Continuar con Google · {$roleTitle}</title>
    <style>
        * { box-sizing: border-box; font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", sans-serif; }
        body { margin: 0; background: #ffffff; color: #1f2937; display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 20px; }
        .card { width: 100%; max-width: 390px; border: 1px solid #e5e7eb; border-radius: 22px; padding: 26px 22px; box-shadow: 0 12px 32px rgba(0,0,0,0.06); }
        .g-badge { width: 48px; height: 48px; border-radius: 14px; background: #f8fafc; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 24px; color: #4285F4; margin: 0 auto 14px; }
        h1 { font-size: 20px; text-align: center; margin: 0 0 6px; color: #0f172a; }
        p.sub { font-size: 13px; text-align: center; color: #64748b; margin: 0 0 20px; line-height: 1.45; }
        label { display: block; font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 6px; }
        input { width: 100%; padding: 13px 14px; border: 1.5px solid #cbd5e1; border-radius: 12px; font-size: 15px; margin-bottom: 14px; outline: none; }
        input:focus { border-color: #0b4b5b; }
        button { width: 100%; padding: 14px; border: none; border-radius: 13px; background: #0b4b5b; color: white; font-size: 15px; font-weight: 700; cursor: pointer; }
        details { margin-top: 18px; background: #f8fafc; border-radius: 12px; padding: 10px 12px; border: 1px solid #e2e8f0; font-size: 11px; color: #475569; }
        summary { font-weight: 600; cursor: pointer; }
        code { display: block; margin-top: 6px; background: #0f172a; color: #e2e8f0; padding: 8px; border-radius: 8px; word-break: break-all; }
    </style>
</head>
<body>
    <div class="card">
        <div class="g-badge">G</div>
        <h1>Continuar con Google</h1>
        <p class="sub">Acceso directo OAuth 2.0 hacia <strong>{$roleTitle}</strong>.<br>(Entorno local de pruebas activo)</p>
        <form method="POST" action="{$actionUrl}">
            <input type="hidden" name="state" value="{$state}">
            <label>Correo de Google</label>
            <input type="email" name="email" required value="{$sampleEmail}" placeholder="tucorreo@gmail.com">
            <label>Nombre de la cuenta</label>
            <input type="text" name="name" required value="{$sampleName}" placeholder="Tu nombre completo">
            <button type="submit">Continuar como esta cuenta</button>
        </form>
        <details>
            <summary>¿Cómo conectar Google Cloud real en .env?</summary>
            Agrega tus credenciales gratuitas de Google Cloud Console en <strong>.env</strong>:
            <code>GOOGLE_CLIENT_ID=tu_client_id<br>GOOGLE_CLIENT_SECRET=tu_secret<br>GOOGLE_REDIRECT_URI={$callbackUrl}</code>
        </details>
    </div>
</body>
</html>
HTML;

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function googleCallback(Request $request): RedirectResponse
    {
        $state = (string) $request->query('state', '');
        $cached = $state !== '' ? Cache::pull("mobile_google_state:{$state}") : null;
        $role = is_array($cached) && ($cached['role'] ?? '') === 'doctor' ? 'doctor' : 'patient';

        if (! $cached) {
            return $this->redirectToAppScheme($role, [
                'error' => 'La sesión de autorización con Google expiró. Intenta nuevamente.',
            ]);
        }

        if ($request->filled('error')) {
            return $this->redirectToAppScheme($role, [
                'error' => 'Inicio de sesión con Google cancelado.',
            ]);
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return $this->redirectToAppScheme($role, [
                'error' => 'No se recibió el código de autorización de Google.',
            ]);
        }

        try {
            $redirectUri = config('services.google.redirect') ?: url('/api/v1/mobile/oauth/google/callback');
            $tokenResp = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $redirectUri,
                'grant_type' => 'authorization_code',
            ]);

            if (! $tokenResp->successful()) {
                return $this->redirectToAppScheme($role, [
                    'error' => 'No se pudo validar la credencial con Google.',
                ]);
            }

            $accessToken = $tokenResp->json('access_token');
            $userResp = Http::withToken($accessToken)->timeout(10)->get('https://openidconnect.googleapis.com/v1/userinfo');

            if (! $userResp->successful() || ! $userResp->json('email')) {
                return $this->redirectToAppScheme($role, [
                    'error' => 'Google no devolvió un correo electrónico verificado.',
                ]);
            }

            $email = strtolower(trim((string) $userResp->json('email')));
            $name = trim((string) ($userResp->json('name') ?: Str::before($email, '@')));

            return $this->completeGoogleSignIn($role, $email, $name);
        } catch (\Throwable $e) {
            Log::error('Error en Google OAuth móvil: ' . $e->getMessage());

            return $this->redirectToAppScheme($role, [
                'error' => 'Ocurrió un error al conectar con Google.',
            ]);
        }
    }

    public function googleDevComplete(Request $request): RedirectResponse
    {
        abort_unless(config('app.debug'), 403);

        $data = $request->validate([
            'state' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $cached = Cache::pull("mobile_google_state:{$data['state']}");
        if (! is_array($cached)) {
            return $this->redirectToAppScheme('patient', [
                'error' => 'La ventana de autorización expiró. Vuelve a intentarlo.',
            ]);
        }

        $role = ($cached['role'] ?? '') === 'doctor' ? 'doctor' : 'patient';
        $email = strtolower(trim($data['email']));
        $name = trim($data['name']);

        return $this->completeGoogleSignIn($role, $email, $name);
    }

    private function completeGoogleSignIn(string $role, string $email, string $name): RedirectResponse
    {
        if ($role === 'doctor') {
            $existingUser = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

            if (! $existingUser) {
                return $this->redirectToAppScheme('doctor', [
                    'register_email' => $email,
                    'register_name' => $name,
                ]);
            }

            if ($existingUser->role !== 'doctor') {
                return $this->redirectToAppScheme('doctor', [
                    'error' => 'Este correo de Google está registrado como paciente, no como especialista.',
                ]);
            }

            if ($existingUser->status !== 'approved') {
                $notice = $existingUser->status === 'rejected'
                    ? 'La solicitud profesional de esta cuenta fue rechazada por administración.'
                    : 'Tu cuenta de especialista está pendiente de aprobación del Administrador.';

                return $this->redirectToAppScheme('doctor', [
                    'notice' => $notice,
                ]);
            }

            $token = ApiToken::issueFor($existingUser, 'ios-doctor-google');

            return $this->redirectToAppScheme('doctor', [
                'token' => $token,
            ]);
        }

        // Flujo Paciente
        $existingUser = User::query()->with('perfil')->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($existingUser && $existingUser->role !== 'patient') {
            return $this->redirectToAppScheme('patient', [
                'error' => 'Este correo corresponde a una cuenta médica o administrativa.',
            ]);
        }

        $patientUser = $existingUser ?: DB::transaction(function () use ($email, $name) {
            $newUser = new User([
                'name' => $name,
                'email' => $email,
                'password' => Str::random(24),
            ]);
            $newUser->role = 'patient';
            $newUser->status = 'approved';
            $newUser->save();

            $parts = preg_split('/\s+/', trim($name), 2);
            Patient::query()->create([
                'user_id' => $newUser->id,
                'tipo_documento' => 'CI',
                'numero_documento' => 'GGL-' . $newUser->id . '-' . substr((string) time(), -5),
                'nombres' => $parts[0] ?: $name,
                'apellidos' => $parts[1] ?? 'Melascan',
                'email' => $email,
            ]);

            return $newUser->load('perfil');
        });

        $token = ApiToken::issueFor($patientUser, 'ios-patient-google');

        return $this->redirectToAppScheme('patient', [
            'token' => $token,
        ]);
    }

    private function redirectToAppScheme(string $role, array $params): RedirectResponse
    {
        $scheme = $role === 'doctor' ? 'melascanmedico' : 'melascan';
        $query = http_build_query($params);

        return redirect()->away("{$scheme}://oauth?{$query}");
    }

    // =========================================================================
    // 2. CÓDIGO RÁPIDO DE 6 DÍGITOS AL CORREO (MAGIC CODE / OTP SIN CONTRASEÑA)
    // =========================================================================

    public function sendLoginOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'role' => ['required', 'in:patient,doctor'],
        ]);

        $email = strtolower(trim($data['email']));
        $role = $data['role'];

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role', $role)
            ->first();

        if (! $user) {
            return response()->json([
                'message' => $role === 'doctor'
                    ? 'No encontramos una cuenta de especialista con ese correo.'
                    : 'No encontramos una cuenta con ese correo. Regístrate primero.',
            ], 404);
        }

        if ($role === 'doctor' && $user->status !== 'approved') {
            return response()->json([
                'message' => 'Tu cuenta de especialista aún está pendiente de autorización administrativa.',
            ], 403);
        }

        $code = (string) random_int(100000, 999999);
        Cache::put("mobile_otp:{$role}:{$email}", [
            'hash' => Hash::make($code),
            'attempts' => 0,
        ], now()->addMinutes(10));

        $this->sendCodeEmail(
            $email,
            'Tu código de acceso a Melascan',
            "Hola {$user->name},\n\nTu código de 6 dígitos para ingresar a Melascan sin contraseña es:\n\n{$code}\n\nEste código vence en 10 minutos."
        );

        $payload = [
            'message' => 'Te enviamos un código de 6 dígitos a tu correo electrónico.',
        ];
        if (config('app.debug')) {
            $payload['dev_code'] = $code;
        }

        return response()->json($payload);
    }

    public function verifyLoginOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
            'role' => ['required', 'in:patient,doctor'],
        ]);

        $email = strtolower(trim($data['email']));
        $role = $data['role'];
        $cacheKey = "mobile_otp:{$role}:{$email}";
        $entry = Cache::get($cacheKey);

        if (! is_array($entry)) {
            return response()->json([
                'message' => 'El código expiró o no existe. Solicita uno nuevo.',
            ], 422);
        }

        if (($entry['attempts'] ?? 0) >= 5) {
            Cache::forget($cacheKey);

            return response()->json([
                'message' => 'Demasiados intentos fallidos. Solicita un nuevo código.',
            ], 429);
        }

        if (! Hash::check($data['code'], $entry['hash'])) {
            $entry['attempts'] = ($entry['attempts'] ?? 0) + 1;
            Cache::put($cacheKey, $entry, now()->addMinutes(10));

            return response()->json([
                'message' => 'El código ingresado es incorrecto.',
            ], 422);
        }

        Cache::forget($cacheKey);

        $user = User::query()
            ->with('perfil')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role', $role)
            ->first();

        if (! $user || ($role === 'doctor' && $user->status !== 'approved')) {
            return response()->json([
                'message' => 'Cuenta no disponible para iniciar sesión.',
            ], 403);
        }

        $token = ApiToken::issueFor($user, "ios-{$role}-otp");

        return response()->json([
            'token' => $token,
            'data' => $role === 'doctor' ? $this->formatDoctor($user) : $this->formatPatient($user),
        ]);
    }

    // =========================================================================
    // 3. RECUPERACIÓN DE CONTRASEÑA CON CÓDIGO DE 6 DÍGITOS
    // =========================================================================

    public function sendPasswordResetCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'role' => ['required', 'in:patient,doctor'],
        ]);

        $email = strtolower(trim($data['email']));
        $role = $data['role'];

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role', $role)
            ->first();

        if (! $user) {
            return response()->json([
                'message' => 'No existe una cuenta registrada con ese correo electrónico.',
            ], 404);
        }

        $code = (string) random_int(100000, 999999);
        Cache::put("mobile_pwd_reset:{$role}:{$email}", [
            'hash' => Hash::make($code),
            'attempts' => 0,
        ], now()->addMinutes(10));

        $this->sendCodeEmail(
            $email,
            'Recuperación de contraseña · Melascan',
            "Hola {$user->name},\n\nUsa este código de 6 dígitos para restablecer tu contraseña en Melascan:\n\n{$code}\n\nVence en 10 minutos."
        );

        $payload = [
            'message' => 'Enviamos un código de recuperación de 6 dígitos a tu correo.',
        ];
        if (config('app.debug')) {
            $payload['dev_code'] = $code;
        }

        return response()->json($payload);
    }

    public function resetPasswordWithCode(Request $request): JsonResponse
    {
        $role = $request->input('role') === 'doctor' ? 'doctor' : 'patient';
        $minLen = $role === 'doctor' ? 8 : 6;

        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', "min:{$minLen}"],
            'role' => ['required', 'in:patient,doctor'],
        ]);

        $email = strtolower(trim($data['email']));
        $cacheKey = "mobile_pwd_reset:{$role}:{$email}";
        $entry = Cache::get($cacheKey);

        if (! is_array($entry)) {
            return response()->json([
                'message' => 'El código de recuperación expiró o no es válido.',
            ], 422);
        }

        if (($entry['attempts'] ?? 0) >= 5) {
            Cache::forget($cacheKey);

            return response()->json([
                'message' => 'Demasiados intentos. Solicita un nuevo código.',
            ], 429);
        }

        if (! Hash::check($data['code'], $entry['hash'])) {
            $entry['attempts'] = ($entry['attempts'] ?? 0) + 1;
            Cache::put($cacheKey, $entry, now()->addMinutes(10));

            return response()->json([
                'message' => 'El código de recuperación no es correcto.',
            ], 422);
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role', $role)
            ->first();

        if (! $user) {
            return response()->json([
                'message' => 'Cuenta no encontrada.',
            ], 404);
        }

        $user->password = $data['password'];
        $user->save();

        // Revocar tokens previos tras cambio de contraseña
        ApiToken::query()->where('user_id', $user->id)->delete();
        Cache::forget($cacheKey);

        return response()->json([
            'message' => 'Tu contraseña se actualizó correctamente. Ya puedes iniciar sesión.',
        ]);
    }

    // =========================================================================
    // 4. ACCESO RÁPIDO CON FACE ID / TOUCH ID (TOKEN BIOMÉTRICO EN KEYCHAIN)
    // =========================================================================

    public function enrollBiometric(Request $request): JsonResponse
    {
        $user = $request->user();
        // Mantener un único token biométrico activo por usuario
        ApiToken::query()
            ->where('user_id', $user->id)
            ->where('name', 'like', 'ios-%-biometric')
            ->delete();

        $biometricToken = ApiToken::issueFor($user, "ios-{$user->role}-biometric");

        return response()->json([
            'biometric_token' => $biometricToken,
        ]);
    }

    public function biometricLogin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'biometric_token' => ['required', 'string'],
            'role' => ['required', 'in:patient,doctor'],
        ]);

        $record = ApiToken::findValid($data['biometric_token']);
        if (! $record || ! $record->user || $record->user->role !== $data['role']) {
            return response()->json([
                'message' => 'El acceso rápido con Face ID expiró. Inicia sesión una vez para reactivarlo.',
            ], 401);
        }

        $user = $record->user->load('perfil');
        if ($data['role'] === 'doctor' && $user->status !== 'approved') {
            return response()->json([
                'message' => 'Tu cuenta de especialista no se encuentra activa.',
            ], 403);
        }

        $record->forceFill(['last_used_at' => now()])->save();
        $sessionToken = ApiToken::issueFor($user, "ios-{$data['role']}-session");

        return response()->json([
            'token' => $sessionToken,
            'data' => $data['role'] === 'doctor' ? $this->formatDoctor($user) : $this->formatPatient($user),
        ]);
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    private function sendCodeEmail(string $to, string $subject, string $body): void
    {
        try {
            Mail::raw($body, function ($message) use ($to, $subject) {
                $message->to($to)->subject($subject);
            });
        } catch (\Throwable $e) {
            Log::warning('No se pudo despachar correo OTP/Recuperación: ' . $e->getMessage());
        }
    }

    private function formatPatient(User $user): array
    {
        $perfil = $user->perfil;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'perfil' => $perfil ? [
                'id' => $perfil->id,
                'nombre_completo' => $perfil->nombre_completo,
                'edad' => (int) $perfil->edad,
                'donde_nacio' => $perfil->donde_nacio,
                'ubicacion_actual' => $perfil->ubicacion_actual,
                'plataforma' => $perfil->plataforma,
                'color_cabello' => $perfil->color_cabello,
                'color_piel' => $perfil->color_piel,
                'created_at' => $perfil->created_at?->toIso8601String() ?? now()->toIso8601String(),
            ] : null,
        ];
    }

    private function formatDoctor(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'medical_license_number' => $user->medical_license_number,
            'professional_specialty' => $user->professional_specialty ?: 'Dermatología',
            'professional_phone' => $user->professional_phone,
            'clinic_city' => $user->clinic_city,
            'clinic_address' => $user->clinic_address,
            'consultation_mode' => $user->consultation_mode ?: 'presencial',
            'clinic_latitude' => $user->clinic_latitude,
            'clinic_longitude' => $user->clinic_longitude,
        ];
    }
}
