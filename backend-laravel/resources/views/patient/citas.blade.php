@extends('layouts.panel')

@section('contenido_panel')
<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <span class="text-danger fw-bold small text-uppercase" style="letter-spacing: 0.1em;">Atención Médica Especializada</span>
            <h2 class="fw-bold m-0 text-dark">Citas con Especialistas</h2>
            <p class="text-secondary mb-0">Agenda tu consulta con médicos dermatólogos, consulta tus citas y descarga tus recetas y certificados.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary btn-sm" id="btn-refresh-citas" type="button">
                <i class="bi bi-arrow-clockwise"></i> Actualizar
            </button>
            <button type="button" class="btn btn-custom-red btn-sm d-inline-flex align-items-center gap-1" id="btn-nueva-cita-top">
                <i class="bi bi-plus-circle-fill"></i> Nueva Cita
            </button>
        </div>
    </div>

    <!-- Banner si el usuario tiene una evaluación de riesgo reciente -->
    @if($ultimaEvaluacion)
    <div class="card card-custom border-start border-{{ $ultimaEvaluacion->nivel_riesgo === 'Alto' ? 'danger' : ($ultimaEvaluacion->nivel_riesgo === 'Moderado' ? 'warning' : 'info') }} border-4 p-3 mb-4 bg-white shadow-sm">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle p-2 bg-{{ $ultimaEvaluacion->nivel_riesgo === 'Alto' ? 'danger' : ($ultimaEvaluacion->nivel_riesgo === 'Moderado' ? 'warning' : 'info') }}-subtle text-{{ $ultimaEvaluacion->nivel_riesgo === 'Alto' ? 'danger' : ($ultimaEvaluacion->nivel_riesgo === 'Moderado' ? 'warning' : 'info') }}">
                    <i class="bi bi-shield-exclamation fs-4"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1">Última evaluación Melascan: Riesgo {{ $ultimaEvaluacion->nivel_riesgo }} (Puntaje {{ $ultimaEvaluacion->puntaje_total }}/5)</h6>
                    <p class="small text-muted mb-0">Completada el {{ $ultimaEvaluacion->created_at->format('d/m/Y H:i') }}. Puedes vincular los datos de esta evaluación al solicitar tu consulta.</p>
                </div>
            </div>
            <button class="btn btn-sm btn-outline-danger" type="button" id="btn-autollenar-motivo" data-eval-riesgo="{{ $ultimaEvaluacion->nivel_riesgo }}" data-eval-puntaje="{{ $ultimaEvaluacion->puntaje_total }}">
                <i class="bi bi-link-45deg"></i> Adjuntar motivo de evaluación
            </button>
        </div>
    </div>
    @endif

    <!-- Alert Box for Notifications -->
    <div id="cita-alert" class="alert d-none shadow-sm mb-4" role="alert"></div>
    <section id="patient-treatment-reminders" class="card card-custom p-3 mb-4 d-none" aria-live="polite">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div><h3 class="h5 fw-bold mb-1">Recordatorios y tratamiento</h3><p class="small text-secondary mb-0">Avisos dentro de esta página; no se envían por WhatsApp.</p></div>
            <span class="badge text-bg-primary" id="patient-reminder-count">0 avisos</span>
        </div>
        <div id="patient-reminder-list" class="row g-3 mt-1"></div>
    </section>

    <!-- Navegación por pestañas -->
    <ul class="nav nav-pills mb-4 gap-2" id="citasTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active px-4 py-2 fw-semibold" id="tab-mis-citas-btn" type="button" role="tab" data-bs-toggle="pill" data-bs-target="#tab-mis-citas" aria-controls="tab-mis-citas" aria-selected="true">
                <i class="bi bi-journal-medical me-1"></i> Mis Citas ({{ $citas->count() }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link px-4 py-2 fw-semibold" id="tab-agendar-btn" type="button" role="tab" data-bs-toggle="pill" data-bs-target="#tab-agendar" aria-controls="tab-agendar" aria-selected="false">
                <i class="bi bi-calendar-plus me-1"></i> Agendar Nueva Cita
            </button>
        </li>
    </ul>

    <div class="tab-content" id="citasTabContent">
        <!-- PESTAÑA 1: MIS CITAS -->
        <div class="tab-pane fade show active" id="tab-mis-citas" role="tabpanel" aria-labelledby="tab-mis-citas-btn">
            @if($citas->isEmpty())
            <div class="card card-custom p-5 text-center bg-white shadow-sm">
                <div class="my-3 text-secondary">
                    <i class="bi bi-calendar2-heart fs-1 text-danger"></i>
                </div>
                <h4 class="fw-bold">No tienes citas médicas registradas</h4>
                <p class="text-muted mb-4" style="max-width: 500px; margin: 0 auto;">Agenda tu primera consulta con un especialista dermatólogo para revisión presencial o seguimiento clínico.</p>
                <div>
                    <button type="button" class="btn btn-custom-red" id="btn-agendar-primera-cita">
                        <i class="bi bi-calendar-plus-fill me-1"></i> Agendar mi primera cita
                    </button>
                </div>
            </div>
            @else
            <div class="row g-4">
                @foreach($citas as $cita)
                <div class="col-lg-6" id="cita-card-{{ $cita->id }}">
                    <div class="card card-custom h-100 p-4 bg-white shadow-sm border position-relative">
                        <!-- Top Header of Card -->
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <span class="badge text-bg-light border text-secondary fw-semibold small mb-1">
                                    <i class="bi bi-tag-fill me-1"></i> {{ $cita->especialidad }}
                                </span>
                                <h5 class="fw-bold mb-0 text-dark">
                                    Dr(a). {{ $cita->doctor->name ?? 'Especialista' }}
                                </h5>
                                @if($cita->doctor && $cita->doctor->medical_license_number)
                                <small class="text-muted">Matrícula: {{ $cita->doctor->medical_license_number }}</small>
                                @endif
                            </div>
                            <div>
                                @php
                                    $statusBadge = match($cita->estado) {
                                        'Pendiente' => ['bg' => 'warning text-dark', 'text' => 'Pendiente / En Espera', 'icon' => 'hourglass-split'],
                                        'EnTriaje' => ['bg' => 'info text-dark', 'text' => 'En Triaje', 'icon' => 'heart-pulse'],
                                        'EsperandoDoctor' => ['bg' => 'primary', 'text' => 'Listo para Médico', 'icon' => 'person-check-fill'],
                                        'EnConsulta' => ['bg' => 'success', 'text' => 'En Consulta Médica', 'icon' => 'activity'],
                                        'Finalizada' => ['bg' => 'success-subtle text-success border border-success', 'text' => 'Atendida / Finalizada', 'icon' => 'check-circle-fill'],
                                        'Cancelada' => ['bg' => 'danger-subtle text-danger border border-danger', 'text' => 'Cancelada', 'icon' => 'x-circle-fill'],
                                        default => ['bg' => 'secondary', 'text' => $cita->estado, 'icon' => 'circle'],
                                    };
                                @endphp
                                <span class="badge bg-{{ $statusBadge['bg'] }} px-3 py-2 fw-semibold">
                                    <i class="bi bi-{{ $statusBadge['icon'] }} me-1"></i> {{ $statusBadge['text'] }}
                                </span>
                            </div>
                        </div>

                        <!-- Info Grid -->
                        <div class="p-3 bg-light rounded-3 mb-3 small">
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <span class="text-muted d-block">Fecha y Hora:</span>
                                    <strong class="text-dark">
                                        <i class="bi bi-calendar-event text-danger me-1"></i>
                                        {{ $cita->inicio_at ? $cita->inicio_at->translatedFormat('d M Y · H:i') : 'Por definir' }}
                                    </strong>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-muted d-block">Sede / Ubicación:</span>
                                    <strong class="text-dark">
                                        <i class="bi bi-geo-alt text-danger me-1"></i>
                                        {{ $cita->doctor->clinic_address ?: ($cita->schedule->sede ?? 'Sede Central Melascan') }}
                                    </strong>
                                    @if($cita->doctor?->clinic_city)<span class="d-block text-secondary">{{ $cita->doctor->clinic_city }}</span>@endif
                                </div>
                                @if($cita->doctor && $cita->doctor->clinic_latitude !== null && $cita->doctor->clinic_longitude !== null)
                                <div class="col-12"><a class="btn btn-sm btn-outline-primary mt-2" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination={{ $cita->doctor->clinic_latitude }},{{ $cita->doctor->clinic_longitude }}">Ver mapa e indicaciones</a></div>
                                @endif
                                @if($cita->motivo_consulta)
                                <div class="col-12 mt-2 pt-2 border-top">
                                    <span class="text-muted d-block">Motivo de consulta:</span>
                                    <span class="text-dark">{{ $cita->motivo_consulta }}</span>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Detalle Clínico si fue atendida o tiene triaje -->
                        @if($cita->triage || $cita->consultation)
                        <div class="accordion accordion-flush mb-3" id="acc-{{ $cita->id }}">
                            <div class="accordion-item border rounded-3 overflow-hidden">
                                <h2 class="accordion-header" id="heading-{{ $cita->id }}">
                                    <button class="accordion-button collapsed py-2 px-3 small fw-bold bg-white text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $cita->id }}">
                                        <i class="bi bi-clipboard2-pulse me-2 text-danger"></i> Ver Registro Clínico y Diagnóstico
                                    </button>
                                </h2>
                                <div id="collapse-{{ $cita->id }}" class="accordion-collapse collapse" data-bs-parent="#acc-{{ $cita->id }}">
                                    <div class="accordion-body p-3 small bg-white">
                                        @if($cita->triage)
                                        <div class="mb-3">
                                            <strong class="text-primary d-block mb-1"><i class="bi bi-heart-pulse"></i> Signos Vitales (Triaje):</strong>
                                            <div class="row g-2 text-muted">
                                                @if($cita->triage->temperatura_c)<div class="col-4">Temp: <strong>{{ $cita->triage->temperatura_c }} °C</strong></div>@endif
                                                @if($cita->triage->frecuencia_cardiaca)<div class="col-4">Pulso: <strong>{{ $cita->triage->frecuencia_cardiaca }} bpm</strong></div>@endif
                                                @if($cita->triage->peso_kg)<div class="col-4">Peso: <strong>{{ $cita->triage->peso_kg }} kg</strong></div>@endif
                                            </div>
                                        </div>
                                        @endif

                                        @if($cita->consultation)
                                        <div class="mb-2">
                                            <strong class="text-dark d-block"><i class="bi bi-journal-text text-danger"></i> Evaluación del Especialista:</strong>
                                            <p class="mb-1 text-secondary">{{ $cita->consultation->evaluacion ?: 'Evaluación registrada en consulta médica.' }}</p>
                                        </div>
                                        @if($cita->consultation->diagnostico_texto)
                                        <div class="mb-2">
                                            <strong class="text-dark d-block">Diagnóstico:</strong>
                                            <span class="badge bg-secondary me-1">{{ $cita->consultation->diagnostico_cie10 ?? 'CIE-10' }}</span>
                                            <span class="text-dark">{{ $cita->consultation->diagnostico_texto }}</span>
                                        </div>
                                        @endif
                                        @if($cita->consultation->plan)
                                        <div class="mb-2">
                                            <strong class="text-dark d-block">Plan de tratamiento:</strong>
                                            <p class="mb-0 text-secondary">{{ $cita->consultation->plan }}</p>
                                        </div>
                                        @endif
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif

                        <!-- Botones de Acción y Descargas -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-auto pt-2 border-top">
                            <div class="d-flex gap-2 flex-wrap">
                                @if($cita->consultation && $cita->consultation->prescriptions->isNotEmpty())
                                    @foreach($cita->consultation->prescriptions as $receta)
                                    <a href="/api/v1/medical/documents/prescription/{{ $receta->id }}/pdf" target="_blank" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> Receta Médica (PDF)
                                    </a>
                                    @endforeach
                                @endif

                                @if($cita->consultation && $cita->consultation->certificate)
                                <a href="/api/v1/medical/documents/certificate/{{ $cita->consultation->certificate->id }}/pdf" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-award-fill me-1"></i> Certificado Médico (PDF)
                                </a>
                                @endif
                            </div>

                            @if(in_array($cita->estado, ['Pendiente', 'EnTriaje', 'EsperandoDoctor']))
                            <button type="button" class="btn btn-sm btn-outline-danger btn-cancelar-cita" data-id="{{ $cita->id }}">
                                <i class="bi bi-x-circle"></i> Cancelar Cita
                            </button>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>

        <!-- PESTAÑA 2: AGENDAR NUEVA CITA -->
        <div class="tab-pane fade" id="tab-agendar" role="tabpanel" aria-labelledby="tab-agendar-btn">
            <div class="card card-custom p-4 p-md-5 bg-white shadow-sm" id="nueva-cita-card">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <h4 class="fw-bold mb-1 text-dark"><i class="bi bi-calendar-check text-danger me-2"></i>Formulario de Reserva Médica</h4>
                        <p class="text-secondary small mb-4">Selecciona especialidad, especialista, fecha y el horario de tu preferencia.</p>

                        <form id="form-agendar-paciente" class="row g-3">
                            @csrf
                            <!-- 1. Especialidad -->
                            <div class="col-md-6">
                                <label for="select-especialidad" class="form-label fw-semibold small">1. Especialidad médica *</label>
                                <select id="select-especialidad" class="form-select" data-recommended="{{ $recommendedSpecialty }}" required>
                                    <option value="">Selecciona especialidad…</option>
                                    @foreach($specialties as $esp)
                                    <option value="{{ $esp }}" {{ $recommendedSpecialty === $esp || (!$recommendedSpecialty && $loop->first) ? 'selected' : '' }}>{{ $esp }}</option>
                                    @endforeach
                                </select>
                                @if($recommendedSpecialty)<small class="form-text text-secondary">Según tu evaluación Melascan, se sugiere solicitar valoración de {{ $recommendedSpecialty }}. La evaluación no sustituye un diagnóstico médico.</small>@endif
                            </div>

                            <!-- 2. Médico Especialista -->
                            <div class="col-md-3">
                                <label for="filter-city" class="form-label fw-semibold small">Ciudad</label>
                                <input id="filter-city" class="form-control" maxlength="120" placeholder="Ej. Cochabamba">
                            </div>
                            <div class="col-md-3">
                                <label for="filter-modality" class="form-label fw-semibold small">Modalidad</label>
                                <select id="filter-modality" class="form-select"><option value="">Todas</option><option value="presencial">Presencial</option><option value="virtual">Virtual</option></select>
                            </div>
                            <div class="col-md-6">
                                <label for="select-doctor" class="form-label fw-semibold small">2. Especialista disponible *</label>
                                <select id="select-doctor" class="form-select" required>
                                    <option value="">Selecciona una especialidad</option>
                                </select>
                            </div>
                            <div class="col-md-6 d-flex align-items-end"><button type="button" class="btn btn-sm btn-outline-secondary" id="capture-patient-location">Usar mi ubicación para ver distancia</button><span id="patient-location-status" class="small text-secondary ms-2"></span></div>
                            <div class="col-12 d-none" id="doctor-location-preview"></div>

                            <!-- 3. Fecha de consulta -->
                            <div class="col-md-6">
                                <label for="input-fecha" class="form-label fw-semibold small">3. Fecha de atención *</label>
                                <input type="date" id="input-fecha" class="form-control" min="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required>
                            </div>

                            <!-- 4. Horario / Turno -->
                            <div class="col-md-6">
                                <label for="select-slot" class="form-label fw-semibold small">4. Horario disponible *</label>
                                <select id="select-slot" class="form-select" required disabled>
                                    <option value="">Selecciona médico y fecha</option>
                                </select>
                            </div>

                            <!-- Grid visual de horarios -->
                            <div class="col-12" id="container-slots-visual" style="display: none;">
                                <label class="form-label fw-semibold small text-muted">Horarios del día:</label>
                                <div id="slots-buttons-grid" class="d-flex flex-wrap gap-2"></div>
                            </div>

                            <!-- 5. Motivo de consulta -->
                            <div class="col-12">
                                <label for="input-motivo" class="form-label fw-semibold small">5. Motivo de la consulta / Síntomas</label>
                                <textarea id="input-motivo" class="form-control" rows="3" placeholder="Describe brevemente el motivo de tu consulta (ej. revisión de lunar sospechoso, picazón, cambio de tamaño o color)..." maxlength="4000"></textarea>
                            </div>

                            <!-- 6. Datos del Paciente (Pre-llenados) -->
                            <div class="col-12 mt-4 pt-3 border-top">
                                <h6 class="fw-bold text-dark mb-2"><i class="bi bi-person-vcard text-danger me-1"></i> Datos de Identificación del Paciente</h6>
                                <p class="small text-muted mb-3">Estos datos son requeridos por el especialista para abrir tu expediente clínico oficial.</p>
                                
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label for="p-doc-type" class="form-label small">Tipo de Documento</label>
                                        <select id="p-doc-type" class="form-select form-select-sm" required>
                                            <option value="CI" selected>C.I.</option>
                                            <option value="DNI">D.N.I.</option>
                                            <option value="Pasaporte">Pasaporte</option>
                                            <option value="Extranjeria">Carnet Extranjería</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="p-doc-num" class="form-label small">N.º de Documento *</label>
                                        <input type="text" id="p-doc-num" class="form-control form-control-sm" value="{{ $patient->numero_documento ?? ($perfil->ci ?? '') }}" required placeholder="Ej. 12345678">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="p-birth-date" class="form-label small">Fecha de Nacimiento</label>
                                        <input type="date" id="p-birth-date" class="form-control form-control-sm" max="{{ today()->subDay()->toDateString() }}" value="{{ $patient?->fecha_nacimiento?->toDateString() }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="p-first-name" class="form-label small">Nombres *</label>
                                        <input type="text" id="p-first-name" class="form-control form-control-sm" value="{{ $patient->nombres ?? ($perfil->nombre_completo ?? $user->name) }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="p-last-name" class="form-label small">Apellidos *</label>
                                        <input type="text" id="p-last-name" class="form-control form-control-sm" value="{{ $patient->apellidos ?? '—' }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="p-phone" class="form-label small">Teléfono / WhatsApp</label>
                                        <input type="text" id="p-phone" class="form-control form-control-sm" value="{{ $patient->telefono ?? ($perfil->telefono ?? '') }}" placeholder="Ej. 76543210">
                                    </div>
                                </div>
                            </div>

                            <!-- Botón Guardar -->
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-custom-red w-100 py-2 fs-6 fw-bold" id="btn-submit-reserva">
                                    <i class="bi bi-calendar-check-fill me-1"></i> Confirmar y Reservar Cita
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Columna Lateral informativa -->
                    <div class="col-lg-5">
                        <div class="bg-light p-4 rounded-4 h-100 border">
                            <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-info-circle text-danger me-2"></i>Información del Servicio</h5>
                            
                            <div class="d-flex align-items-start gap-3 mb-3">
                                <div class="badge bg-danger rounded-circle p-2"><i class="bi bi-shield-check fs-6"></i></div>
                                <div>
                                    <strong class="d-block text-dark small">Especialistas Certificados</strong>
                                    <span class="text-secondary small">Nuestros médicos cuentan con registro profesional y entrenamiento en diagnóstico de melanoma y patologías dermatológicas.</span>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3 mb-3">
                                <div class="badge bg-danger rounded-circle p-2"><i class="bi bi-clock-history fs-6"></i></div>
                                <div>
                                    <strong class="d-block text-dark small">Flujo en Tiempo Real</strong>
                                    <span class="text-secondary small">Una vez agendada tu cita, aparecerá inmediatamente en la agenda del especialista. Podrás ver el estado en vivo cuando te llamen a consulta.</span>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3 mb-4">
                                <div class="badge bg-danger rounded-circle p-2"><i class="bi bi-file-earmark-medical fs-6"></i></div>
                                <div>
                                    <strong class="d-block text-dark small">Recetas y Certificados Digitales</strong>
                                    <span class="text-secondary small">Al finalizar tu consulta médica, podrás descargar en formato PDF oficial tus recetas y certificados firmados por el especialista.</span>
                                </div>
                            </div>

                            <div class="card border-0 bg-white p-3 shadow-sm rounded-3">
                                <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-question-circle text-danger me-1"></i> ¿Dudas o consultas?</h6>
                                <p class="text-muted small mb-0">Comunícate con recepción o soporte clínico para reprogramar horarios o solicitar atención prioritaria.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const api = '/api/v1/medical';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const alertBox = document.querySelector('#cita-alert');

    function notify(message, type = 'success') {
        alertBox.className = `alert alert-${type} shadow-sm`;
        alertBox.innerHTML = message;
        alertBox.classList.remove('d-none');
        alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // Usa el mismo mecanismo de pestañas para los botones de navegación y las acciones rápidas.
    function switchTab(tabId) {
        const tabBtnMisCitas = document.querySelector('#tab-mis-citas-btn');
        const tabBtnAgendar = document.querySelector('#tab-agendar-btn');
        const paneAgendar = document.querySelector('#tab-agendar');
        const targetButton = tabId === 'agendar' ? tabBtnAgendar : tabBtnMisCitas;

        if (window.bootstrap?.Tab && targetButton) {
            window.bootstrap.Tab.getOrCreateInstance(targetButton).show();
        } else {
            const paneMisCitas = document.querySelector('#tab-mis-citas');
            tabBtnMisCitas?.classList.toggle('active', tabId !== 'agendar');
            tabBtnAgendar?.classList.toggle('active', tabId === 'agendar');
            tabBtnMisCitas?.setAttribute('aria-selected', String(tabId !== 'agendar'));
            tabBtnAgendar?.setAttribute('aria-selected', String(tabId === 'agendar'));
            paneMisCitas?.classList.toggle('show', tabId !== 'agendar');
            paneMisCitas?.classList.toggle('active', tabId !== 'agendar');
            paneAgendar?.classList.toggle('show', tabId === 'agendar');
            paneAgendar?.classList.toggle('active', tabId === 'agendar');
        }

        if (tabId === 'agendar') {
            if (selectEspecialidad.value && selectDoctor.options.length <= 1) {
                cargarDoctores().then(cargarHorarios);
            }
            paneAgendar?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    window.activarTab = switchTab;

    // Asignar eventos de clic a los botones de pestañas y botones de acción
    document.querySelector('#tab-mis-citas-btn')?.addEventListener('click', (e) => {
        e.preventDefault();
        switchTab('mis-citas');
    });

    document.querySelector('#tab-agendar-btn')?.addEventListener('click', (e) => {
        e.preventDefault();
        switchTab('agendar');
    });

    document.querySelector('#btn-nueva-cita-top')?.addEventListener('click', (e) => {
        e.preventDefault();
        switchTab('agendar');
    });

    document.querySelector('#btn-agendar-primera-cita')?.addEventListener('click', (e) => {
        e.preventDefault();
        switchTab('agendar');
    });

    // Botón de refrescar citas
    document.querySelector('#btn-refresh-citas')?.addEventListener('click', () => {
        window.location.reload();
    });

    // Botón de autollenar con evaluación Melascan
    const btnAutollenar = document.querySelector('#btn-autollenar-motivo');
    if (btnAutollenar) {
        btnAutollenar.addEventListener('click', () => {
            const riesgo = btnAutollenar.dataset.evalRiesgo;
            const puntaje = btnAutollenar.dataset.evalPuntaje;
            const inputMotivo = document.querySelector('#input-motivo');
            inputMotivo.value = `Consulta de valoración por evaluación Melascan IA (Nivel de riesgo: ${riesgo}, Puntuación: ${puntaje}/5.0). Solicito revisión dermatológica de lesión en piel.`;
            switchTab('agendar');
            inputMotivo.focus();
        });
    }

    const selectEspecialidad = document.querySelector('#select-especialidad');
    const selectDoctor = document.querySelector('#select-doctor');
    const inputFecha = document.querySelector('#input-fecha');
    const selectSlot = document.querySelector('#select-slot');
    const containerVisual = document.querySelector('#container-slots-visual');
    const gridVisual = document.querySelector('#slots-buttons-grid');
    const patientLocation = { lat: null, lng: null };
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    }[char]));

    function renderDoctorLocation() {
        const doctor = selectDoctor.selectedOptions[0];
        const container = document.querySelector('#doctor-location-preview');
        if (!doctor?.value) {
            container.classList.add('d-none');
            container.innerHTML = '';
            return;
        }
        container.classList.remove('d-none');
        const { city, address, mode, latitude, longitude, distance } = doctor.dataset;
        const mapLink = latitude && longitude
            ? `<a class="btn btn-sm btn-outline-primary mt-2" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(latitude)},${encodeURIComponent(longitude)}">Ver mapa y cómo llegar</a>`
            : '';
        container.innerHTML = `<div class="alert alert-light border mb-0"><strong>${escapeHtml(address || 'Consultorio sin dirección registrada')}</strong>
            ${city ? `<span class="d-block text-secondary">${escapeHtml(city)}</span>` : ''}
            <span class="d-block small text-secondary">Modalidad: ${escapeHtml(mode || 'presencial')}${distance ? ` · A ${escapeHtml(distance)} km de tu ubicación` : ''}</span>${mapLink}</div>`;
    }

    document.querySelector('#capture-patient-location').addEventListener('click', () => {
        if (!navigator.geolocation) {
            notify('Este navegador no permite obtener la ubicación GPS.', 'danger');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                patientLocation.lat = coords.latitude;
                patientLocation.lng = coords.longitude;
                document.querySelector('#patient-location-status').textContent = 'Ubicación detectada.';
                cargarDoctores();
            },
            (error) => notify(`No se pudo obtener la ubicación: ${error.message}`, 'danger'),
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
        );
    });

    async function cargarDoctores() {
        const esp = selectEspecialidad.value;
        if (!esp) {
            selectDoctor.disabled = true;
            selectDoctor.innerHTML = '<option value="">Selecciona una especialidad</option>';
            return;
        }
        selectDoctor.disabled = true;
        selectDoctor.innerHTML = '<option value="">Cargando especialistas…</option>';
        try {
            const query = new URLSearchParams({ specialty: esp });
            const city = document.querySelector('#filter-city').value.trim();
            const modality = document.querySelector('#filter-modality').value;
            if (city) query.set('city', city);
            if (modality) query.set('modality', modality);
            if (patientLocation.lat !== null && patientLocation.lng !== null) {
                query.set('lat', patientLocation.lat);
                query.set('lng', patientLocation.lng);
            }
            const res = await fetch(`${api}/doctors?${query}`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
            });
            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.message || 'No se pudieron cargar los especialistas.');
            }
            if (data.data && data.data.length > 0) {
                selectDoctor.innerHTML = '<option value="">Selecciona un médico…</option>' +
                    data.data.map(d => `<option value="${d.id}" data-address="${escapeHtml(d.clinic_address)}" data-city="${escapeHtml(d.clinic_city)}" data-mode="${escapeHtml(d.consultation_mode)}" data-latitude="${escapeHtml(d.clinic_latitude)}" data-longitude="${escapeHtml(d.clinic_longitude)}" data-distance="${escapeHtml(d.distance_km)}">${escapeHtml(d.name)} (${escapeHtml(d.professional_specialty || 'Especialista')})${d.distance_km !== null ? ` · ${escapeHtml(d.distance_km)} km` : ''}</option>`).join('');
                selectDoctor.disabled = false;
                if (data.data.length === 1) {
                    selectDoctor.value = data.data[0].id;
                }
                renderDoctorLocation();
            } else {
                selectDoctor.innerHTML = '<option value="">No hay especialistas con esos filtros</option>';
                renderDoctorLocation();
            }
        } catch (error) {
            selectDoctor.innerHTML = '<option value="">Error al cargar especialistas</option>';
            notify(error.message || 'No se pudieron cargar los especialistas.', 'danger');
        }
    }

    function formatSlotTime(startsAt) {
        const time = startsAt.match(/T(\d{2}):(\d{2})/);
        return time ? `${time[1]}:${time[2]}` : new Date(startsAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    async function cargarHorarios() {
        const doctorId = selectDoctor.value;
        const specialty = selectEspecialidad.value;
        const date = inputFecha.value;

        if (!doctorId || !specialty || !date) {
            selectSlot.disabled = true;
            selectSlot.innerHTML = '<option value="">Selecciona médico y fecha</option>';
            containerVisual.style.display = 'none';
            return;
        }

        selectSlot.disabled = true;
        selectSlot.innerHTML = '<option value="">Buscando horarios disponibles…</option>';
        gridVisual.innerHTML = '';
        containerVisual.style.display = 'none';

        try {
            const query = new URLSearchParams({ doctor_id: doctorId, specialty, date });
            const res = await fetch(`${api}/availability?${query}`, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
            });
            const body = await res.json();

            if (!res.ok) {
                throw new Error(body.message || 'No se pudieron consultar los horarios.');
            }

            const slots = body.data ?? [];
            if (slots.length === 0) {
                selectSlot.innerHTML = '<option value="">No hay horarios disponibles para esta fecha</option>';
                return;
            }

            selectSlot.innerHTML = '<option value="">Selecciona una hora de atención…</option>' +
                slots.map((s, idx) => {
                    const horaStr = formatSlotTime(s.starts_at);
                    return `<option value="${idx}" data-schedule="${s.schedule_id}" data-start="${s.starts_at}">${horaStr}</option>`;
                }).join('');
            selectSlot.disabled = false;

            // Renderizar slots visuales
            containerVisual.style.display = 'block';
            gridVisual.innerHTML = slots.map((s, idx) => {
                const horaStr = formatSlotTime(s.starts_at);
                return `<button type="button" class="btn btn-sm btn-outline-secondary btn-slot-chip" data-idx="${idx}">${horaStr}</button>`;
            }).join('');

            // Click en chips de horarios
            gridVisual.querySelectorAll('.btn-slot-chip').forEach(btn => {
                btn.addEventListener('click', () => {
                    gridVisual.querySelectorAll('.btn-slot-chip').forEach(b => b.classList.remove('btn-danger', 'text-white'));
                    btn.classList.add('btn-danger', 'text-white');
                    selectSlot.value = btn.dataset.idx;
                });
            });

        } catch (error) {
            selectSlot.innerHTML = `<option value="">No se pudieron cargar los horarios</option>`;
            notify(error.message || 'No se pudieron consultar los horarios.', 'danger');
        }
    }

    selectEspecialidad.addEventListener('change', () => {
        cargarDoctores().then(() => cargarHorarios());
    });
    selectDoctor.addEventListener('change', () => {
        renderDoctorLocation();
        cargarHorarios();
    });
    document.querySelector('#filter-city').addEventListener('change', () => cargarDoctores().then(cargarHorarios));
    document.querySelector('#filter-modality').addEventListener('change', () => cargarDoctores().then(cargarHorarios));
    inputFecha.addEventListener('change', cargarHorarios);

    // Carga inicial de doctores y horarios
    if (selectEspecialidad.value) {
        cargarDoctores().then(() => {
            if (selectDoctor.value) cargarHorarios();
        });
    }

    // Submit del Formulario de Reserva
    const formReserva = document.querySelector('#form-agendar-paciente');
    formReserva.addEventListener('submit', async (e) => {
        e.preventDefault();

        const slotOpt = selectSlot.selectedOptions[0];
        if (!slotOpt || !slotOpt.dataset.start) {
            notify('Por favor selecciona un horario disponible de la lista.', 'warning');
            return;
        }

        const btnSubmit = document.querySelector('#btn-submit-reserva');
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Procesando reserva…';

        const payload = {
            doctor_id: Number(selectDoctor.value),
            schedule_id: Number(slotOpt.dataset.schedule),
            starts_at: slotOpt.dataset.start,
            reason: document.querySelector('#input-motivo').value || 'Consulta dermatológica general',
            patient: {
                document_type: document.querySelector('#p-doc-type').value,
                document_number: document.querySelector('#p-doc-num').value,
                first_name: document.querySelector('#p-first-name').value,
                last_name: document.querySelector('#p-last-name').value,
                birth_date: document.querySelector('#p-birth-date').value || null,
                phone: document.querySelector('#p-phone').value || null,
            }
        };

        try {
            const response = await fetch(`${api}/appointments`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify(payload)
            });

            const body = await response.json();
            if (!response.ok) {
                const errors = body.errors ? Object.values(body.errors).flat().join(' ') : '';
                throw new Error(errors || body.message || 'No se pudo reservar la cita.');
            }

            notify('<strong>¡Cita reservada con éxito!</strong> Tu consulta ha sido agregada a la agenda del especialista en tiempo real.', 'success');
            formReserva.reset();
            setTimeout(() => {
                window.location.reload();
            }, 1200);

        } catch (error) {
            notify(error.message, 'danger');
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = '<i class="bi bi-calendar-check-fill me-1"></i> Confirmar y Reservar Cita';
        }
    });

    // Cancelar Cita
    document.querySelectorAll('.btn-cancelar-cita').forEach(btn => {
        btn.addEventListener('click', async () => {
            const id = btn.dataset.id;
            if (!confirm('¿Estás seguro de que deseas cancelar esta cita médica?')) return;
            btn.disabled = true;
            try {
                const res = await fetch(`${api}/appointments/${id}/cancel`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: '{}'
                });
                const body = await res.json();
                if (!res.ok) throw new Error(body.message || 'Error al cancelar la cita.');
                notify('La cita fue cancelada correctamente.', 'info');
                setTimeout(() => window.location.reload(), 1000);
            } catch (err) {
                notify(err.message, 'danger');
                btn.disabled = false;
            }
        });
    });

    const reminderPanel = document.querySelector('#patient-treatment-reminders');
    const reminderList = document.querySelector('#patient-reminder-list');

    async function loadPatientReminders() {
        const response = await fetch(`${api}/patient/reminders`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        });
        const body = await response.json();
        if (!response.ok) throw new Error(body.message || 'No se pudieron cargar los recordatorios.');
        const plans = body.data ?? [];
        reminderPanel.classList.toggle('d-none', plans.length === 0);
        const pending = plans.reduce((total, plan) => total + plan.today_tasks.filter((task) => !task.checked_in).length
            + (plan.follow_up_reminder ? 1 : 0), 0);
        document.querySelector('#patient-reminder-count').textContent = `${pending} ${pending === 1 ? 'aviso' : 'avisos'}`;
        reminderList.innerHTML = plans.map((plan) => `<div class="col-lg-6"><article class="border rounded-3 p-3 h-100">
            <h4 class="h6 fw-bold">${escapeHtml(plan.treatment_name || 'Seguimiento médico')}</h4>
            ${plan.instructions ? `<p class="small text-secondary mb-2">${escapeHtml(plan.instructions)}</p>` : ''}
            ${plan.follow_up_reminder ? `<p class="alert alert-warning py-2 small">Recuerda tu cita de control el ${escapeHtml(plan.follow_up_on)}.</p>` : ''}
            <p class="small mb-2">Adherencia registrada: <strong>${escapeHtml(plan.adherence_percent)}%</strong></p>
            <div class="d-flex flex-wrap gap-2">${plan.today_tasks.map((task) => task.checked_in
                ? `<span class="badge text-bg-success">${escapeHtml(task.label)}: registrado</span>`
                : `<button type="button" class="btn btn-sm btn-outline-primary" data-action="treatment-checkin" data-consultation="${plan.consultation_id}" data-period="${task.period}">${escapeHtml(task.label)} · marcar cumplida</button>`).join('')}</div>
            ${plan.follow_up_on ? `<p class="small text-secondary mt-2 mb-0">Control indicado: ${escapeHtml(plan.follow_up_on)}</p>` : ''}
        </article></div>`).join('');
    }

    reminderList.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action="treatment-checkin"]');
        if (!button) return;
        button.disabled = true;
        try {
            const response = await fetch(`${api}/patient/treatment-checkins`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    consultation_id: Number(button.dataset.consultation),
                    period: button.dataset.period,
                }),
            });
            const body = await response.json();
            if (!response.ok) throw new Error(body.message || 'No se pudo registrar el cumplimiento.');
            notify('Cumplimiento de rutina registrado en tu seguimiento.', 'success');
            await loadPatientReminders();
        } catch (error) {
            button.disabled = false;
            notify(error.message, 'danger');
        }
    });

    loadPatientReminders().catch((error) => notify(error.message, 'warning'));
    window.setInterval(() => loadPatientReminders().catch((error) => notify(error.message, 'warning')), 60000);
});
</script>
@endpush
