<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Acceso administrativo · MELASCAN</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    <style>
        body { min-height: 100vh; display: grid; place-items: center; background: linear-gradient(135deg, #edf2f7, #f8fafc); }
        .admin-login-card { width: min(100% - 2rem, 460px); border: 0; border-radius: 20px; box-shadow: 0 24px 70px #102a4318; overflow: hidden; }
        .admin-login-head { padding: 2rem; color: #fff; background: linear-gradient(135deg, #172b4d, #344563); }
    </style>
</head>
<body>
<main class="card admin-login-card">
    <header class="admin-login-head">
        <div class="small text-uppercase fw-bold opacity-75">Acceso restringido</div>
        <h1 class="h3 fw-bold mt-2 mb-1">Portal administrativo</h1>
        <p class="mb-0 opacity-75">Solo para cuentas autorizadas.</p>
    </header>
    <div class="card-body p-4 p-md-5">
        <form method="POST" action="{{ route('admin.secure.login.store') }}">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autocomplete="username" required autofocus>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-4">
                <label for="password" class="form-label">Contraseña</label>
                <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" required>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-check mb-4">
                <input id="remember" name="remember" value="1" type="checkbox" class="form-check-input">
                <label for="remember" class="form-check-label">Mantener sesión iniciada</label>
            </div>
            <button class="btn btn-dark w-100 py-2 fw-bold" type="submit">Ingresar al panel</button>
        </form>
    </div>
</main>
</body>
</html>
