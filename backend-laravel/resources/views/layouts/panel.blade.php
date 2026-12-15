<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MELASCAN - Panel de Control</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f6f9; }
        .sidebar { background-color: #1e2833; color: #fff; }
        .sidebar .brand { padding: 20px; font-weight: bold; font-style: italic; color: #ff5252; font-size: 22px; }
        .sidebar .nav-link { color: #a0aec0; padding: 12px 20px; display: flex; align-items: center; gap: 10px; border-left: 4px solid transparent; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { color: #fff; background-color: #2d3748; border-left-color: #ff5252; }
        .main-content { padding: 40px; }
        .card-custom { border-radius: 15px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .btn-custom-red { background-color: #b71c1c; color: white; border-radius: 8px; font-weight: bold; padding: 10px 24px; }
        .btn-custom-red:hover { background-color: #d32f2f; color: white; }

        @media (min-width: 768px) {
            .sidebar {
                position: sticky;
                top: 0;
                align-self: flex-start;
                height: 100vh;
                overflow-y: auto;
            }
            .sidebar .nav {
                padding-bottom: 20px;
            }
        }
    </style>
</head>
<body>

<div class="container-fluid m-0 p-0">
    <div class="row g-0">
        <div class="col-md-2 sidebar p-0">
            <div class="brand text-center border-bottom border-secondary mb-3">
                MELASCAN
                <div style="font-size: 11px; color: #cbd5e0; font-style: normal; font-weight: normal;">SISTEMA DE TRIAJE IA</div>
            </div>
            <nav class="nav flex-column">
                <a class="nav-link {{ Request::is('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <i class="bi bi-house-door-fill"></i> Inicio
                </a>
                @if(auth()->user()->role === 'patient')
                <a class="nav-link {{ Request::is('dashboard/perfil') ? 'active' : '' }}" href="{{ route('perfil.show') }}"><i class="bi bi-person-fill"></i> Mi Perfil</a>
                <a class="nav-link {{ Request::is('dashboard/diagnose') ? 'active' : '' }}" href="{{ route('formulario') }}">
                    <i class="bi bi-activity"></i> Diagnóstico Melascan
                </a>
                <a class="nav-link {{ Request::is('dashboard/citas*') ? 'active' : '' }}" href="{{ route('patient.appointments') }}">
                    <i class="bi bi-calendar-heart-fill"></i> Citas con Especialista
                </a>
                <a class="nav-link {{ Request::is('dashboard/seguimiento') ? 'active' : '' }}" href="{{ route('seguimiento') }}"><i class="bi bi-calendar-check-fill"></i> Seguimiento</a>
                <a class="nav-link {{ Request::is('dashboard/donde-estoy') ? 'active' : '' }}" href="{{ route('donde.estoy') }}"><i class="bi bi-geo-alt-fill"></i> Dónde estoy</a>
                @endif
                
                <div class="border-top border-secondary mt-4 pt-2">
                    <a class="nav-link text-danger" href="{{ route('logout') }}" 
                       onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
                    </a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
                </div>
            </nav>
        </div>

        <div class="col-md-10 main-content">
            @yield('contenido_panel')
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>