@extends('layouts.panel')

@section('contenido_panel')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="m-0">Mi Perfil</h2>
        <a href="{{ route('perfil.create') }}" class="btn btn-outline-secondary btn-sm">Editar</a>
    </div>

    @if ($perfil)
        <div class="row g-4">
            <!-- Card: Información Personal -->
            <div class="col-md-6">
                <div class="card card-custom p-4 h-100">
                    <h5 class="mb-4 text-primary">
                        <i class="bi bi-person-circle"></i> Información Personal
                    </h5>
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="text-muted small">Nombre Completo</div>
                            <h6 class="fw-bold">{{ $perfil->nombre_completo }}</h6>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">Edad</div>
                            <h6 class="fw-bold">{{ $perfil->edad }} años</h6>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">Color de Cabello</div>
                            <h6 class="fw-bold">
                                <span class="badge" style="background-color: {{ $colorMap[$perfil->color_cabello] ?? '#999999' }}; color: #fff; padding: 6px 10px;">
                                    {{ $perfil->color_cabello }}
                                </span>
                            </h6>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">Tono de Piel</div>
                            <h6 class="fw-bold">
                                <span class="badge bg-secondary text-white" style="padding: 6px 10px;">
                                    {{ $perfil->color_piel ?? 'No especificado' }}
                                </span>
                            </h6>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card: Ubicación -->
            <div class="col-md-6">
                <div class="card card-custom p-4 h-100">
                    <h5 class="mb-4 text-primary">
                        <i class="bi bi-geo-alt-fill"></i> Ubicación
                    </h5>
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="text-muted small">Lugar de Nacimiento</div>
                            <h6 class="fw-bold">{{ $perfil->donde_nacio }}</h6>
                        </div>
                        <div class="col-12">
                            <div class="text-muted small">Ubicación Actual</div>
                            <h6 class="fw-bold">{{ $perfil->ubicacion_actual }}</h6>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card: Datos Adicionales -->
            <div class="col-md-6">
                <div class="card card-custom p-4 h-100">
                    <h5 class="mb-4 text-primary">
                        <i class="bi bi-info-circle-fill"></i> ¿Cómo nos Conociste?
                    </h5>
                    <div class="text-muted small">Plataforma de Referencia</div>
                    <h6 class="fw-bold mb-3">{{ $perfil->plataforma }}</h6>

                    <hr class="my-3">

                    <div class="text-muted small">Fecha de Registro</div>
                    <h6 class="fw-bold">{{ $perfil->created_at ? \Carbon\Carbon::parse($perfil->created_at)->locale('es')->translatedFormat('d \\d\\e F \\d\\e\\l Y') : 'N/A' }}</h6>
                </div>
            </div>

            <!-- Card: Resumen de Cuenta -->
            <div class="col-md-6">
                <div class="card card-custom p-4 h-100" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff;">
                    <h5 class="mb-4">
                        <i class="bi bi-shield-check"></i> Estado de Cuenta
                    </h5>
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="small opacity-75">Usuario</div>
                            <h6 class="fw-bold">{{ Auth::user()->name }}</h6>
                        </div>
                        <div class="col-12">
                            <div class="small opacity-75">Email</div>
                            <h6 class="fw-bold">{{ Auth::user()->email }}</h6>
                        </div>
                        <div class="col-12 mt-2">
                            <span class="badge bg-light text-dark">Perfil Completo</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="d-flex gap-2">
                    <a href="{{ route('formulario') }}" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Nueva Evaluación
                    </a>
                    <a href="{{ route('seguimiento') }}" class="btn btn-outline-primary">
                        <i class="bi bi-graph-up"></i> Ver Seguimiento
                    </a>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-warning" role="alert">
            <strong>Perfil no completado.</strong> Por favor, completa tu perfil antes de continuar.
            <br>
            <a href="{{ route('perfil.create') }}" class="btn btn-warning btn-sm mt-2">Completar Perfil</a>
        </div>
    @endif
</div>

<style>
    .card-custom {
        border-radius: 15px;
        border: none;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .card-custom:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }
    .text-primary {
        color: #ff5252 !important;
    }
</style>

@endsection
