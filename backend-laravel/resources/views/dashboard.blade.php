@extends('layouts.panel')

@section('contenido_panel')
<div class="card card-custom p-4 p-md-5">
    <h1 class="fw-bold mb-2">¡Bienvenido, Paciente!</h1>
    <p class="text-muted fs-5 mb-4">Has ingresado al sistema experto para la detección temprana de melanoma y atención médica integral.</p>

    <div class="row g-4" style="max-width: 900px;">
        <div class="col-md-6">
            <div class="card border-start border-danger border-4 p-4 bg-light h-100 d-flex flex-column">
                <h4 class="text-danger fw-bold mb-2"><i class="bi bi-activity me-1"></i> Evaluación de Riesgo</h4>
                <p class="text-secondary mb-4 flex-grow-1">Inicia el formulario de diagnóstico basado en sintomatología, morfología ABCDE y análisis IA.</p>
                <div>
                    <a href="{{ route('formulario') }}" class="btn btn-custom-red w-100">COMENZAR DIAGNÓSTICO</a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card border-start border-primary border-4 p-4 bg-light h-100 d-flex flex-column">
                <h4 class="text-primary fw-bold mb-2"><i class="bi bi-calendar-heart-fill me-1"></i> Citas con Especialista</h4>
                <p class="text-secondary mb-4 flex-grow-1">Agenda tu consulta presencial con nuestros dermatólogos, revisa tus citas y descarga recetas médicas.</p>
                <div>
                    <a href="{{ route('patient.appointments') }}" class="btn btn-primary w-100 fw-bold">AGENDAR / VER CITAS</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection