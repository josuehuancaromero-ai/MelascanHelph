<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Acceso especialista · MELASCAN</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    <style>
        body { min-height: 100vh; display: grid; place-items: center; background: linear-gradient(135deg, #edf5fb, #f8fbfe); }
        .specialist-login-card { width: min(100% - 2rem, 460px); border: 0; border-radius: 22px; box-shadow: 0 24px 70px #163a5518; overflow: hidden; }
        .specialist-login-head { padding: 2rem; color: #fff; background: linear-gradient(135deg, #173c5b, #276b9b); }
    </style>
</head>
<body>
<main class="card specialist-login-card">
    <header class="specialist-login-head">
        <div class="small text-uppercase fw-bold opacity-75">Portal profesional</div>
        <h1 class="h3 fw-bold mt-2 mb-1">Iniciar sesión especialista</h1>
        <p class="mb-0 opacity-75">Acceso al portal profesional.</p>
    </header>
    <div class="card-body p-4 p-md-5">
        @if (session('status'))
            <div class="alert alert-info" role="status">{{ session('status') }}</div>
        @endif
        <form method="POST" action="{{ route('specialist.login.store') }}">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Correo profesional</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autocomplete="username" required autofocus>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Contraseña</label>
                <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" required>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-check mb-4">
                <input id="remember" name="remember" value="1" type="checkbox" class="form-check-input">
                <label for="remember" class="form-check-label">Mantener sesión iniciada</label>
            </div>
            <button class="btn btn-primary w-100 py-2 fw-bold" type="submit">Ingresar al portal médico</button>
        </form>
        @if ((config('app.env') === 'local' && config('services.specialist_self_registration')) || filled(config('services.specialist_registration_code')))
            <a class="d-block text-center mt-3" href="{{ route('specialist.register') }}">Crear cuenta de especialista</a>
        @endif
        <a class="d-block text-center mt-3" href="{{ route('register') }}">Crear cuenta de paciente</a>
        <a class="d-block text-center mt-4" href="{{ route('login') }}">Volver al acceso de paciente</a>
    </div>
</main>
</body>
</html>
