@extends('layouts.panel')

@section('contenido_panel')
<div id="medical-app" data-role="{{ auth()->user()->role }}" class="medical-shell">
    <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <span class="medical-eyebrow">Atención clínica</span>
            <h1 class="h2 fw-bold mb-1">Gestión de consultas</h1>
            <p class="text-secondary mb-0">Hola, {{ auth()->user()->name }} · {{ ucfirst(auth()->user()->role) }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span id="connection-state" class="badge text-bg-success">Actualizando</span>
            <button type="button" id="refresh-queue" class="btn btn-outline-primary">Actualizar</button>
        </div>
    </header>

    <div id="medical-alert" class="alert d-none" role="alert" aria-live="polite"></div>
    <div class="row g-4">
        <section class="col-xl-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <span class="medical-eyebrow">Agenda</span>
                            <h2 id="list-heading" class="h4 fw-bold mb-0">Citas de hoy</h2>
                        </div>
                        <input type="date" id="appointment-date" class="form-control form-control-sm" aria-label="Fecha de citas">
                    </div>
                    <div id="appointment-list" class="d-grid gap-3">
                        <p class="text-secondary">Cargando citas…</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="col-xl-7">
            <div id="booking-panel" class="card border-0 shadow-sm mb-4 d-none">
                <div class="card-body p-4">
                    <span class="medical-eyebrow">Portal del paciente</span>
                    <h2 class="h4 fw-bold">Solicitar una consulta</h2>
                    <form id="booking-form" class="row g-3">
                        <div class="col-md-6">
                            <label for="specialty" class="form-label">Especialidad</label>
                            <select id="specialty" class="form-select" required><option value="">Seleccione…</option></select>
                        </div>
                        <div class="col-md-6">
                            <label for="doctor" class="form-label">Médico</label>
                            <select id="doctor" class="form-select" required disabled><option value="">Seleccione especialidad</option></select>
                        </div>
                        <div class="col-md-6">
                            <label for="booking-date" class="form-label">Fecha</label>
                            <input id="booking-date" type="date" class="form-control" min="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-6">
                            <label for="slot" class="form-label">Horario disponible</label>
                            <select id="slot" class="form-select" required disabled><option value="">Seleccione médico y fecha</option></select>
                        </div>
                        <div class="col-12">
                            <label for="reason" class="form-label">Motivo de consulta (opcional)</label>
                            <textarea id="reason" class="form-control" rows="2" maxlength="4000"></textarea>
                        </div>
                        <div id="reception-patient-fields" class="row g-3">
                            <p class="text-secondary small mb-0">Datos de identificación del paciente</p>
                            <div class="col-md-4"><label class="form-label" for="document-type">Tipo documento</label><input id="document-type" class="form-control" value="CI" required></div>
                            <div class="col-md-4"><label class="form-label" for="document-number">N.º documento</label><input id="document-number" class="form-control" required></div>
                            <div class="col-md-4"><label class="form-label" for="birth-date">Nacimiento</label><input id="birth-date" type="date" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label" for="first-name">Nombres</label><input id="first-name" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label" for="last-name">Apellidos</label><input id="last-name" class="form-control" required></div>
                            <div class="col-12"><label class="form-label" for="phone">Teléfono</label><input id="phone" class="form-control"></div>
                        </div>
                        <div class="col-12"><button class="btn btn-primary" type="submit">Confirmar reserva</button></div>
                    </form>
                </div>
            </div>

            <div id="detail-panel" class="card border-0 shadow-sm d-none">
                <div class="card-body p-4">
                    <div id="detail-content"></div>
                </div>
            </div>
            <div id="empty-detail" class="card border-0 shadow-sm">
                <div class="card-body p-5 text-center text-secondary">
                    <div class="medical-empty-icon" aria-hidden="true">+</div>
                    <h2 class="h5 text-dark">Selecciona una cita</h2>
                    <p class="mb-0">El detalle clínico autorizado aparecerá aquí.</p>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<style>
    .medical-shell { --medical-blue: #245a9b; }
    .medical-eyebrow { display: block; color: var(--medical-blue); font-size: .72rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; margin-bottom: .35rem; }
    .medical-appointment { border: 1px solid #e8edf3; border-radius: 12px; padding: 1rem; background: #fff; }
    .medical-appointment:hover { border-color: #9bb8db; }
    .medical-empty-icon { width: 52px; height: 52px; border-radius: 50%; margin: 0 auto 1rem; background: #edf4fc; color: var(--medical-blue); font-size: 2rem; line-height: 48px; }
    .vital-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: .75rem; }
    .vital-grid .form-label { font-size: .82rem; }
</style>
@vite('resources/js/medical/medical-dashboard.js')
@endpush
