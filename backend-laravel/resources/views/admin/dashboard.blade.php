<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel administrativo · MELASCAN</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-light">
<main class="container py-5">
    <div class="d-flex justify-content-between align-items-center gap-3">
        <div>
            <p class="text-uppercase text-muted fw-bold small mb-1">MELASCAN</p>
            <h1 class="h3 mb-0">Panel administrativo</h1>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary">Cerrar sesión</button>
        </form>
    </div>
    <div class="alert alert-info mt-4" role="status">
        Has iniciado sesión con una cuenta administrativa autorizada.
    </div>
    <a class="btn btn-primary" href="{{ route('admin.secure.doctors.pending') }}">
        Verificar especialistas pendientes
    </a>
</main>
</body>
</html>
