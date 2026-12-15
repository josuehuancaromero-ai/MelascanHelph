@extends('layouts.panel')

@section('contenido_panel')
<div class="container">
    <!-- Encabezado del Reporte -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-{{ session('nivel_color', 'info') }} shadow-sm" role="alert">
                <h4 class="alert-heading mb-2">
                    <i class="bi bi-file-earmark-medical"></i> Reporte de Triaje Dermatológico
                </h4>
                <p class="mb-0">Evaluación completada el {{ now()->format('d \\d\\e F \\d\\e\\l Y \\a \\l\\a\\s H:i') }}. Gracias por completar el cuestionario. Aquí tienes una visión completa y detallada de tu evaluación.</p>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Sección Principal de Resultados -->
        <div class="col-xl-8">
            <!-- Tarjeta: Nivel de Riesgo y Puntuación -->
            <div class="card card-custom p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h3 class="mb-1">Nivel de Riesgo: <span class="text-capitalize">{{ session('nivel_riesgo') }}</span></h3>
                        <p class="text-muted mb-0">Puntuación Total: <strong>{{ session('puntaje_total') }}</strong> sobre 5</p>
                    </div>
                    <span class="badge bg-{{ session('nivel_color', 'secondary') }} py-2 px-3 text-uppercase fw-bold">{{ session('nivel_riesgo') }}</span>
                </div>

                <div class="mb-4">
                    <div class="progress" style="height: 28px; border-radius: 12px; overflow: hidden;">
                        <div class="progress-bar bg-{{ session('nivel_color', 'secondary') }}" role="progressbar" style="width: {{ min(100, session('puntaje_total') * 20) }}%;" aria-valuenow="{{ session('puntaje_total') * 20 }}" aria-valuemin="0" aria-valuemax="100">
                            <strong>{{ session('puntaje_total') * 20 }}%</strong>
                        </div>
                    </div>
                </div>

                <div class="alert alert-light border-start border-{{ session('nivel_color', 'secondary') }} border-4 p-3" role="alert">
                    <h6 class="fw-bold mb-2">Interpretación del Riesgo:</h6>
                    <p class="mb-0 text-muted small">
                        @if(strtolower(session('nivel_riesgo')) === 'bajo')
                            Tu lesión presenta características favorables con bajo riesgo. Continúa con protección solar regular y autoexamen mensual.
                        @elseif(strtolower(session('nivel_riesgo')) === 'moderado')
                            Tu lesión requiere monitoreo cuidadoso. Se recomienda vigilancia periódica y consulta dermatológica en 3-6 meses.
                        @elseif(strtolower(session('nivel_riesgo')) === 'alto')
                            Tu lesión presenta características que requieren evaluación especializada. Se recomienda consulta urgente con dermatólogo.
                        @else
                            Consulta con un especialista para una evaluación más detallada.
                        @endif
                    </p>
                </div>
            </div>

            <!-- Tarjeta: Desglose del Criterio ABCDE -->
            <div class="card card-custom p-4 mb-4">
                <h4 class="mb-4">
                    <i class="bi bi-list-check"></i> Desglose del Criterio ABCDE
                </h4>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100 bg-light-custom">
                            <h6 class="fw-bold text-primary mb-2">
                                <i class="bi bi-circle"></i> Asimetría (A)
                            </h6>
                            <p class="small text-muted mb-2">Evaluación de la uniformidad de la forma</p>
                            <p class="small mb-0">
                                <strong>Estado:</strong> 
                                @if(session('puntaje_total', 0) >= 4)
                                    <span class="badge bg-danger">Asimétrica</span>
                                @elseif(session('puntaje_total', 0) >= 2.5)
                                    <span class="badge bg-warning">Parcialmente simétrica</span>
                                @else
                                    <span class="badge bg-success">Simétrica</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100 bg-light-custom">
                            <h6 class="fw-bold text-primary mb-2">
                                <i class="bi bi-square"></i> Bordes (B)
                            </h6>
                            <p class="small text-muted mb-2">Análisis de regularidad del contorno</p>
                            <p class="small mb-0">
                                <strong>Estado:</strong>
                                @if(session('puntaje_total', 0) >= 4)
                                    <span class="badge bg-danger">Irregulares</span>
                                @elseif(session('puntaje_total', 0) >= 2.5)
                                    <span class="badge bg-warning">Parcialmente regulares</span>
                                @else
                                    <span class="badge bg-success">Regulares</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100 bg-light-custom">
                            <h6 class="fw-bold text-primary mb-2">
                                <i class="bi bi-palette"></i> Color (C)
                            </h6>
                            <p class="small text-muted mb-2">Distribución y variedad de tonalidades</p>
                            <p class="small mb-0">
                                <strong>Estado:</strong>
                                @if(session('puntaje_total', 0) >= 4)
                                    <span class="badge bg-danger">Múltiples colores</span>
                                @elseif(session('puntaje_total', 0) >= 2.5)
                                    <span class="badge bg-warning">2-3 colores</span>
                                @else
                                    <span class="badge bg-success">Color uniforme</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded-3 p-3 h-100 bg-light-custom">
                            <h6 class="fw-bold text-primary mb-2">
                                <i class="bi bi-rulers"></i> Diámetro (D)
                            </h6>
                            <p class="small text-muted mb-2">Estimación del tamaño de la lesión</p>
                            <p class="small mb-0">
                                <strong>Estado:</strong>
                                @if(session('puntaje_total', 0) >= 4)
                                    <span class="badge bg-danger">> 6mm</span>
                                @elseif(session('puntaje_total', 0) >= 2.5)
                                    <span class="badge bg-warning">4-6mm</span>
                                @else
                                    <span class="badge bg-success">< 4mm</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <div class="border rounded-3 p-3 bg-light-custom">
                            <h6 class="fw-bold text-primary mb-2">
                                <i class="bi bi-arrow-repeat"></i> Evolución (E)
                            </h6>
                            <p class="small text-muted mb-2">Registro de cambios en el tiempo</p>
                            <p class="small mb-0">
                                <strong>Recomendación:</strong> Documenta fotografías periódicas de la lesión para comparación. Cualquier cambio notable debe ser reportado a tu dermatólogo.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tarjeta: Recomendaciones Preventivas Detalladas -->
            <div class="card card-custom p-4 mb-4">
                <h4 class="mb-4">
                    <i class="bi bi-shield-check"></i> Recomendaciones Preventivas Personalizadas
                </h4>
                
                @php
                    $nivel = strtolower(session('nivel_riesgo', 'bajo'));
                @endphp

                @if($nivel === 'bajo')
                    <div class="alert alert-success bg-light-success border-0 p-3 mb-3">
                        <strong>Perfil: Riesgo Bajo</strong>
                    </div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <strong>Protección Solar:</strong> Usa protector solar SPF 30+ diariamente, especialmente en horas de 10:00 a 16:00
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <strong>Autoexamen:</strong> Realiza autoexamen dermatológico mensualmente (método del espejo)
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <strong>Ropa Protectora:</strong> Usa prendas con factor UV cuando disfrutes del exterior prolongadamente
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <strong>Sombra:</strong> Busca sombra cuando sea posible, especialmente durante el mediodía
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <strong>Revisión Dermatológica:</strong> Consulta anualmente con un dermatólogo para revisión preventiva
                        </li>
                    </ul>
                @elseif($nivel === 'moderado')
                    <div class="alert alert-warning bg-light-warning border-0 p-3 mb-3">
                        <strong>Perfil: Riesgo Moderado</strong>
                    </div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-warning me-2"></i>
                            <strong>Protección Solar Intensiva:</strong> Usa protector solar SPF 50+ diariamente y reaplica cada 2 horas si estás al aire libre
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-warning me-2"></i>
                            <strong>Autoexamen Frecuente:</strong> Realiza autoexamen dermatológico cada 2 semanas. Documenta fotografías para comparación
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-warning me-2"></i>
                            <strong>Protección Completa:</strong> Usa sombreros de ala ancha, gafas de sol UV 100% y camisetas con protección solar
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-warning me-2"></i>
                            <strong>Evitar Exposición Extrema:</strong> Minimiza la exposición solar directa entre las 10:00 y 16:00 horas
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-warning me-2"></i>
                            <strong>Revisión Dermatológica:</strong> Consulta cada 6 meses con un dermatólogo para seguimiento
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-warning me-2"></i>
                            <strong>Hidratación y Cuidado:</strong> Mantén la piel hidratada y evita productos irritantes
                        </li>
                    </ul>
                @else
                    <div class="alert alert-danger bg-light-danger border-0 p-3 mb-3">
                        <strong>Perfil: Riesgo Alto</strong>
                    </div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-danger me-2"></i>
                            <strong>Consulta Dermatológica Urgente:</strong> <strong class="text-danger">IMPORTANTE:</strong> Programa una cita con dermatólogo especialista de inmediato
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-danger me-2"></i>
                            <strong>Protección Solar Máxima:</strong> Usa protector solar SPF 50+ de amplio espectro, reaplica cada 1-2 horas
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-danger me-2"></i>
                            <strong>Autoexamen Semanal:</strong> Realiza autoexamen detallado semanalmente. Toma fotografías de referencia para seguimiento
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-danger me-2"></i>
                            <strong>Evitar Exposición Solar:</strong> Evita al máximo la exposición solar. Si debes estar al aire libre, usa: sombrero de ala ancha, gafas de sol UV 100% y ropa de manga larga
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 ye-2">
                            <i class="bi bi-check-circle-fill text-danger me-2"></i>
                            <strong>Photodocumentación:</strong> Mantén un registro fotográfico detallado de todos los cambios observados
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-danger me-2"></i>
                            <strong>Seguimiento Mensual:</strong> Consulta con tu dermatólogo mínimo cada mes para monitoreo clínico
                        </li>
                        <li class="list-group-item bg-transparent border-0 ps-0 py-2">
                            <i class="bi bi-check-circle-fill text-danger me-2"></i>
                            <strong>Evitar Factores de Riesgo:</strong> No uses camas bronceadoras. Evita quemaduras solares. Limita la exposición prolongada a radiación UV
                        </li>
                    </ul>
                @endif

                @if(session('recomendaciones', false))
                    <div class="mt-4 pt-3 border-top">
                        <h6 class="fw-bold mb-2">Recomendaciones adicionales generadas:</h6>
                        <ul class="list-group list-group-flush">
                            @foreach(session('recomendaciones', []) as $rec)
                                <li class="list-group-item bg-transparent border-0 ps-0">
                                    <i class="bi bi-arrow-right text-primary me-2"></i>
                                    {{ $rec }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <!-- Aviso Legal / Descargo de Responsabilidad -->
            <div class="card card-custom p-4 mb-4 border-start border-4 border-secondary">
                <h6 class="fw-bold mb-3">
                    <i class="bi bi-exclamation-triangle-fill text-secondary"></i> Descargo de Responsabilidad Médica
                </h6>
                <p class="small text-muted mb-0 lh-lg">
                    <strong>AVISO IMPORTANTE:</strong> Este informe es una herramienta de <strong>soporte preventivo</strong> basada en <strong>triaje por inteligencia artificial</strong> y <strong>NO constituye un diagnóstico médico definitivo</strong>. 
                    Los resultados presentados son estimaciones preliminares destinadas únicamente a fines educativos y de conciencia preventiva.
                    <br><br>
                    <strong>Es indispensable la validación y revisión presencial por un dermatólogo especialista.</strong> Cualquier cambio notable en lesiones existentes, nuevas lesiones sospechosas, o inquietudes sobre cambios dermatológicos deben ser evaluadas por un profesional médico calificado. 
                    <br><br>
                    MELASCAN y sus desarrolladores no asumen responsabilidad alguna por decisiones médicas tomadas basándose únicamente en este reporte. Consulte siempre a su médico de confianza.
                </p>
            </div>
        </div>

        <!-- Sección Lateral: Resumen de la Evaluación -->
        <div class="col-xl-4">
            <div class="card card-custom p-4 mb-4 sticky-top" style="top: 20px;">
                <h4 class="mb-4">
                    <i class="bi bi-card-checklist"></i> Resumen Ejecutivo
                </h4>
                
                <div class="mb-4">
                    <p class="text-muted small mb-1">PACIENTE</p>
                    <h5 class="mb-0 fw-bold">{{ session('nombre_paciente') ?: 'Paciente sin identificar' }}</h5>
                </div>

                <hr class="my-3">

                <div class="mb-4">
                    <p class="text-muted small mb-1">NIVEL DE RIESGO</p>
                    <div class="mb-2">
                        <span class="badge bg-{{ session('nivel_color', 'secondary') }} py-2 px-3 text-uppercase fw-bold">{{ session('nivel_riesgo') }}</span>
                    </div>
                    <p class="small text-muted mb-0">
                        @if(strtolower(session('nivel_riesgo')) === 'bajo')
                            Bajo riesgo de malignidad. Seguimiento preventivo anual.
                        @elseif(strtolower(session('nivel_riesgo')) === 'moderado')
                            Riesgo moderado. Seguimiento cada 3-6 meses recomendado.
                        @else
                            Riesgo alto. Evaluación dermatológica urgente necesaria.
                        @endif
                    </p>
                </div>

                <hr class="my-3">

                <div class="mb-4">
                    <p class="text-muted small mb-1">PUNTUACIÓN TOTAL</p>
                    <h3 class="mb-0">
                        <span class="text-{{ session('nivel_color', 'secondary') }}">{{ session('puntaje_total') }}</span>
                        <span class="text-muted fs-6">/5.0</span>
                    </h3>
                </div>

                <hr class="my-3">

                <div class="alert alert-{{ session('nivel_color', 'secondary') }} d-flex align-items-start gap-3 mb-4" role="alert">
                    <i class="bi bi-info-circle-fill fs-5 flex-shrink-0"></i>
                    <div>
                        <h6 class="mb-2 fw-bold">Siguiente Paso</h6>
                        <p class="small mb-0">
                            @if(strtolower(session('nivel_riesgo')) === 'alto')
                                <strong>Consulta dermatológica urgente.</strong> Contáctate con un especialista lo antes posible.
                            @else
                                Revisa tu historial clínico y sigue las recomendaciones preventivas personalizadas.
                            @endif
                        </p>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <a href="{{ route('patient.appointments') }}" class="btn btn-danger btn-lg fw-bold">
                        <i class="bi bi-calendar-plus-fill me-1"></i> Agendar Cita con Especialista
                    </a>
                    <a href="{{ route('seguimiento') }}" class="btn btn-outline-{{ session('nivel_color', 'secondary') }} btn-lg fw-bold">
                        <i class="bi bi-clipboard-data"></i> Ir a Seguimiento
                    </a>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-house-door"></i> Volver al Panel
                    </a>
                </div>

                <hr class="my-3">

                <p class="small text-muted text-center mb-0">
                    <i class="bi bi-calendar3"></i> 
                    Evaluación: {{ now()->format('d/m/Y H:i') }}
                </p>
            </div>
        </div>
    </div>
</div>

<style>
    .card-custom {
        border-radius: 18px;
        border: 1px solid rgba(15, 23, 42, 0.05);
        box-shadow: 0 18px 45px rgba(15, 23, 42, 0.04);
        transition: all 0.3s ease;
    }

    .card-custom:hover {
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.08);
    }

    .progress-bar {
        font-weight: 600;
        transition: width 0.6s ease;
    }

    .bg-light-custom {
        background-color: #f8f9fa !important;
        transition: all 0.3s ease;
    }

    .bg-light-success {
        background-color: rgba(25, 135, 84, 0.1) !important;
    }

    .bg-light-warning {
        background-color: rgba(255, 193, 7, 0.1) !important;
    }

    .bg-light-danger {
        background-color: rgba(220, 53, 69, 0.1) !important;
    }

    .bg-light-custom:hover {
        background-color: #e9ecef !important;
    }

    @media (max-width: 991px) {
        .sticky-top {
            position: static !important;
        }
    }

    .list-group-item {
        padding: 0.75rem 0;
    }

    .list-group-item i {
        font-size: 1.1rem;
    }

    .alert-heading {
        font-weight: 700;
        color: inherit;
    }
</style>

@endsection