<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Registro especialista · MELASCAN</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    <style>
        body { min-height: 100vh; display: grid; place-items: center; background: linear-gradient(135deg, #edf5fb, #f8fbfe); }
        .specialist-register-card { width: min(100% - 2rem, 520px); border: 0; border-radius: 22px; box-shadow: 0 24px 70px #163a5518; overflow: hidden; }
        .specialist-register-head { padding: 2rem; color: #fff; background: linear-gradient(135deg, #173c5b, #276b9b); }
    </style>
</head>
<body>
<main class="card specialist-register-card">
    <header class="specialist-register-head">
        <div class="small text-uppercase fw-bold opacity-75">Registro para pruebas</div>
        <h1 class="h3 fw-bold mt-2 mb-1">Crear cuenta de especialista</h1>
        <p class="mb-0 opacity-75">El acceso al portal requiere aprobación administrativa.</p>
    </header>
    <div class="card-body p-4 p-md-5">
        <form method="POST" action="{{ route('specialist.register.store') }}">
            @csrf
            <div class="mb-3">
                <label for="name" class="form-label">Nombre completo</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" autocomplete="name" required autofocus>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Correo profesional</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autocomplete="email" required>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="medical_license_number" class="form-label">Matrícula profesional</label>
                <input id="medical_license_number" name="medical_license_number" type="text" value="{{ old('medical_license_number') }}" class="form-control @error('medical_license_number') is-invalid @enderror" required>
                @error('medical_license_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="professional_specialty" class="form-label">Especialidad</label>
                <input id="professional_specialty" name="professional_specialty" type="text" value="{{ old('professional_specialty') }}" class="form-control @error('professional_specialty') is-invalid @enderror" required>
                @error('professional_specialty')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="professional_phone" class="form-label">Teléfono profesional (opcional)</label>
                <input id="professional_phone" name="professional_phone" type="tel" value="{{ old('professional_phone') }}" class="form-control @error('professional_phone') is-invalid @enderror" autocomplete="tel">
                @error('professional_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            @if ($requiresRegistrationCode)
                <div class="mb-3">
                    <label for="registration_code" class="form-label">Código de invitación</label>
                    <input id="registration_code" name="registration_code" type="password" class="form-control @error('registration_code') is-invalid @enderror" autocomplete="one-time-code" required>
                    @error('registration_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endif
            <div class="mb-3">
                <label for="password" class="form-label">Contraseña (mínimo 8 caracteres)</label>
                <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-4">
                <label for="password_confirmation" class="form-label">Confirmar contraseña</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary w-100 py-2 fw-bold" type="submit">Enviar solicitud de acceso</button>
        </form>
        <a class="d-block text-center mt-4" href="{{ route('specialist.login') }}">Volver al acceso especialista</a>
        <a class="d-block text-center mt-2" href="{{ route('register') }}">Crear cuenta de paciente</a>
    </div>
</main>
</body>
</html>
