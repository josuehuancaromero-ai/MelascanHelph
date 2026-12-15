<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Verificación de especialistas · MELASCAN</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-light">
<main class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('admin.secure.dashboard') }}" class="text-decoration-none">&larr; Panel administrativo</a>
            <h1 class="h3 mt-2 mb-1">Verificación de especialistas</h1>
            <p class="text-muted mb-0">Revisa las solicitudes pendientes antes de habilitar el acceso profesional.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h2 class="h5 mb-0">Solicitudes pendientes</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Especialista</th>
                        <th scope="col">Correo</th>
                        <th scope="col">Especialidad</th>
                        <th scope="col">Matrícula</th>
                        <th scope="col">Solicitud recibida</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($doctors as $doctor)
                        <tr>
                            <td class="fw-semibold">{{ $doctor->name }}</td>
                            <td>{{ $doctor->email }}</td>
                            <td>{{ $doctor->professional_specialty ?: 'No especificada' }}</td>
                            <td>{{ $doctor->medical_license_number ?: 'No especificada' }}</td>
                            <td>{{ $doctor->created_at?->format('d/m/Y H:i') ?: '—' }}</td>
                            <td>
                                <div class="d-flex justify-content-end gap-2">
                                    <form method="POST" action="{{ route('admin.secure.doctors.approve', $doctor) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">Aprobar</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.secure.doctors.reject', $doctor) }}"
                                          onsubmit="return confirm('¿Rechazar la solicitud de este especialista?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Rechazar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                No hay solicitudes de especialistas pendientes.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($doctors->hasPages())
            <div class="card-footer bg-white">
                {{ $doctors->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </section>
</main>
</body>
</html>
