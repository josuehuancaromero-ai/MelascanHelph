<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Portal especialista · MELASCAN</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/sass/app.scss', 'resources/js/app.js', 'resources/js/medical/specialist-portal.js'])
    <style>
        :root { --sp-ink:#172b3d; --sp-muted:#718295; --sp-blue:#1767a5; --sp-pale:#eef5fa; --sp-line:#e5edf3; }
        body { margin:0; background:#f5f8fb; color:var(--sp-ink); font-family:'DM Sans',sans-serif; }
        .sp-layout { min-height:100vh; display:grid; grid-template-columns:252px minmax(0,1fr); }
        .sp-sidebar { color:#d7e6f2; background:#142a3d; padding:24px 16px; display:flex; flex-direction:column; gap:20px; }
        .sp-brand { padding:5px 12px 22px; border-bottom:1px solid #ffffff1c; color:#fff; font:800 1.1rem Manrope,sans-serif; letter-spacing:.08em; }
        .sp-brand small { display:block; margin-top:5px; color:#95abc0; font:600 .68rem 'DM Sans',sans-serif; letter-spacing:.14em; }
        .sp-nav { display:grid; gap:6px; }
        .sp-nav button { border:0; border-radius:9px; color:#afc2d2; background:transparent; text-align:left; padding:11px 12px; font-weight:600; }
        .sp-nav button:hover,.sp-nav button.active { color:#fff; background:#ffffff16; }
        .sp-user { margin-top:auto; border-top:1px solid #ffffff1c; padding:18px 8px 0; font-size:.86rem; }
        .sp-main { min-width:0; padding:30px clamp(16px,4vw,52px); }
        .sp-topbar { display:flex; justify-content:space-between; align-items:center; gap:15px; margin-bottom:27px; }
        .sp-topbar h1 { margin:0; font:800 clamp(1.3rem,2vw,1.8rem) Manrope,sans-serif; }
        .sp-section { display:none; }
        .sp-section.active { display:block; }
        .sp-card { border:1px solid var(--sp-line); border-radius:16px; box-shadow:0 8px 25px #183c5510; }
        .sp-stat { border:1px solid var(--sp-line); border-radius:15px; background:#fff; padding:18px; height:100%; }
        .sp-stat span { color:var(--sp-muted); font-size:.82rem; font-weight:600; }
        .sp-stat strong { display:block; margin-top:8px; font:800 1.8rem Manrope,sans-serif; }
        .sp-chip { display:inline-flex; border-radius:30px; padding:4px 9px; background:#edf4fa; color:#315d7e; font-size:.75rem; font-weight:700; }
        .sp-patient-row { padding:14px 0; border-bottom:1px solid var(--sp-line); }
        .sp-vitals { display:grid; grid-template-columns:repeat(auto-fit,minmax(125px,1fr)); gap:10px; }
        .sp-vital { background:#f4f8fb; border-radius:10px; padding:12px; }
        #evaluation-image-dialog { width:min(96vw,1100px); max-width:none; max-height:94vh; padding:0; border:0; border-radius:14px; box-shadow:0 20px 70px #0008; }
        #evaluation-image-dialog::backdrop { background:#0b1722cc; }
        .evaluation-image-preview { display:block; max-width:100%; max-height:calc(94vh - 90px); margin:auto; object-fit:contain; }
        .sp-vital small { display:block; color:var(--sp-muted); }
        @media(max-width:850px) { .sp-layout{grid-template-columns:1fr}.sp-sidebar{padding:12px}.sp-brand{padding:8px 12px}.sp-nav{display:flex;overflow-x:auto}.sp-nav button{white-space:nowrap}.sp-user{display:none}.sp-main{padding-top:18px} }
    </style>
</head>
<body>
<div class="sp-layout" id="specialist-portal" data-doctor-id="{{ auth()->id() }}" data-doctor-name="{{ auth()->user()->name }}">
    <aside class="sp-sidebar">
        <div class="sp-brand">MELASCAN<small>PORTAL DEL ESPECIALISTA</small></div>
        <nav class="sp-nav" aria-label="Navegación especialista">
            <button type="button" class="active" data-section="overview">▦ &nbsp; Dashboard</button>
            <button type="button" data-section="consultation">✚ &nbsp; Consulta médica</button>
            <button type="button" data-section="history">◷ &nbsp; Historia clínica</button>
            <button type="button" data-section="schedule">▤ &nbsp; Agenda y horarios</button>
            <button type="button" data-section="reports">▥ &nbsp; Reportes e historial</button>
            <button type="button" data-section="profile">⚙ &nbsp; Mi perfil profesional</button>
        </nav>
        <div class="sp-user">
            <div class="fw-bold text-white">{{ auth()->user()->name }}</div>
            <div class="small text-secondary">{{ auth()->user()->professional_specialty ?: 'Especialista' }}</div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn btn-sm btn-outline-light w-100" type="submit">Cerrar sesión</button></form>
        </div>
    </aside>
    <main class="sp-main">
        <header class="sp-topbar">
            <div><h1 id="section-title">Dashboard principal</h1><div class="text-secondary small">{{ now()->translatedFormat('l, d F Y') }}</div></div>
            <div class="d-flex align-items-center gap-2"><span id="live-status" class="sp-chip">Conectando…</span><button id="refresh-dashboard" class="btn btn-outline-primary btn-sm">Actualizar</button></div>
        </header>
        <div id="specialist-alert" class="alert d-none" aria-live="polite"></div>

        <section class="sp-section active" data-panel="overview">
            <div class="row g-3 mb-4">
                <div class="col-6 col-xl-3"><div class="sp-stat"><span>Pacientes atendidos</span><strong id="stat-attended">—</strong><small>Hoy</small></div></div>
                <div class="col-6 col-xl-3"><div class="sp-stat"><span>En espera</span><strong id="stat-waiting">—</strong><small>Listos para llamado</small></div></div>
                <div class="col-6 col-xl-3"><div class="sp-stat"><span>Pendientes de llamada</span><strong id="stat-pending">—</strong><small>El médico puede llamarlos directamente</small></div></div>
                <div class="col-6 col-xl-3"><div class="sp-stat"><span>Siguiente en cola</span><strong id="stat-next">—</strong><small id="stat-next-time">Sin pacientes</small></div></div>
            </div>
            <div class="card sp-card"><div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between gap-2 align-items-center mb-3"><div><h2 class="h5 fw-bold mb-1">Agenda y cola de atención</h2><p class="text-secondary small mb-0">Pacientes asignados para la jornada, estado en vivo.</p></div><input type="date" id="work-date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" style="max-width:170px" aria-label="Fecha de jornada"></div>
                <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Paciente</th><th>Hora</th><th>Especialidad</th><th>Estado</th><th>Acción</th></tr></thead><tbody id="doctor-queue"><tr><td colspan="5" class="text-secondary">Cargando agenda…</td></tr></tbody></table></div>
                <button id="call-next" class="btn btn-primary mt-2">Llamar siguiente paciente</button>
            </div></div>
        </section>

        <section class="sp-section" data-panel="consultation">
            <div id="consultation-empty" class="card sp-card"><div class="card-body p-5 text-center text-secondary">Llama a un paciente o selecciónalo desde la cola para abrir su ficha.</div></div>
            <div id="consultation-area" class="d-none"></div>
        </section>

        <section class="sp-section" data-panel="history">
            <div class="card sp-card"><div class="card-body p-4">
                <h2 class="h5 fw-bold">Historia clínica del paciente</h2>
                <form id="patient-search-form" class="input-group my-3"><input id="patient-search" class="form-control" placeholder="Documento, nombre o número de expediente" required><button class="btn btn-primary">Buscar</button></form>
                <div id="patient-search-results"></div><div id="patient-timeline" class="mt-3"></div>
            </div></div>
        </section>

        <section class="sp-section" data-panel="schedule">
            <div class="row g-3">
                <div class="col-xl-5"><div class="card sp-card"><div class="card-body p-4">
                    <h2 class="h5 fw-bold">Agregar disponibilidad</h2>
                    <form id="schedule-form" class="row g-3 mt-1">
                        <div class="col-12"><label class="form-label">Especialidad</label><input name="specialty" class="form-control" value="{{ auth()->user()->professional_specialty }}" required></div>
                        <fieldset class="col-12">
                            <legend class="form-label">Días de atención</legend>
                            <div class="d-flex flex-wrap gap-3">
                                @foreach ([1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'] as $weekday => $day)
                                    <div class="form-check">
                                        <input class="form-check-input" id="weekday-{{ $weekday }}" name="weekdays[]" type="checkbox" value="{{ $weekday }}">
                                        <label class="form-check-label" for="weekday-{{ $weekday }}">{{ $day }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                        <div class="col-6"><label class="form-label">Desde</label><input name="start_time" type="time" class="form-control" value="09:00" required></div>
                        <div class="col-6"><label class="form-label">Hasta</label><input name="end_time" type="time" class="form-control" value="13:00" required></div>
                        <div class="col-6"><label class="form-label">Minutos por cita</label><input name="duration_minutes" type="number" min="5" max="240" value="30" class="form-control" required></div>
                        <div class="col-6"><label class="form-label">Sede</label><input name="site" class="form-control"></div>
                        <div class="col-6"><label class="form-label">Vigente desde</label><input name="valid_from" type="date" value="{{ now()->toDateString() }}" class="form-control" required></div>
                        <div class="col-6"><label class="form-label">Vigente hasta</label><input name="valid_until" type="date" class="form-control"></div>
                        <div class="col-12"><button class="btn btn-primary">Guardar horario</button></div>
                    </form>
                    <hr><h3 class="h6 fw-bold">Vacaciones / día no laborable</h3>
                    <form id="absence-form" class="row g-2">
                        <div class="col-6"><label class="form-label">Desde</label><input name="starts_on" type="date" class="form-control" required></div>
                        <div class="col-6"><label class="form-label">Hasta</label><input name="ends_on" type="date" class="form-control" required></div>
                        <div class="col-12"><label class="form-label">Motivo (opcional)</label><input name="reason" class="form-control" maxlength="160"></div>
                        <div class="col-12"><button class="btn btn-outline-primary">Registrar ausencia</button></div>
                    </form>
                </div></div></div>
                <div class="col-xl-7"><div class="card sp-card"><div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h2 class="h5 fw-bold mb-0">Calendario de citas</h2>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Período del calendario">
                            <button type="button" class="btn btn-outline-secondary calendar-mode active" data-mode="day">Día</button>
                            <button type="button" class="btn btn-outline-secondary calendar-mode" data-mode="week">Semana</button>
                            <button type="button" class="btn btn-outline-secondary calendar-mode" data-mode="month">Mes</button>
                            <button type="button" class="btn btn-outline-primary calendar-mode" data-mode="validity">Toda la vigencia</button>
                        </div>
                    </div>
                    <div id="schedule-calendar" class="mt-3"></div><hr><h3 class="h6 fw-bold">Ausencias registradas</h3><div id="absence-list"></div>
                </div></div></div>
            </div>
        </section>

        <section class="sp-section" data-panel="reports">
            <div class="card sp-card"><div class="card-body p-4">
                <h2 class="h5 fw-bold">Historial de atenciones</h2>
                <form id="report-filter" class="row g-2 my-3"><div class="col-md-4"><label for="report-from" class="form-label">Desde</label><input id="report-from" name="from" type="date" value="{{ now()->toDateString() }}" class="form-control"></div><div class="col-md-4"><label for="report-to" class="form-label">Hasta</label><input id="report-to" name="to" type="date" value="{{ now()->toDateString() }}" class="form-control"></div><div class="col-md-4 align-self-end"><button id="report-filter-submit" type="submit" class="btn btn-primary">Filtrar</button></div></form>
                <div id="report-results"></div>
            </div></div>
        </section>

        <section class="sp-section" data-panel="profile">
            <div class="card sp-card"><div class="card-body p-4">
                <h2 class="h5 fw-bold">Perfil profesional</h2><p class="text-secondary">Datos del especialista, registro profesional y sello gráfico para documentos.</p>
                <form id="professional-profile-form" class="row g-3" enctype="multipart/form-data" data-signature-url="{{ auth()->user()->professional_signature_path ? \Illuminate\Support\Facades\Storage::disk('public')->url(auth()->user()->professional_signature_path) : '' }}">
                    <div class="col-md-6"><label class="form-label">Nombre profesional</label><input name="name" class="form-control" value="{{ auth()->user()->name }}" required></div>
                    <div class="col-md-6"><label class="form-label">Correo de acceso</label><input class="form-control" value="{{ auth()->user()->email }}" disabled></div>
                    <div class="col-md-6"><label class="form-label">Especialidad</label><input name="professional_specialty" class="form-control" value="{{ auth()->user()->professional_specialty }}"></div>
                    <div class="col-md-6"><label class="form-label">Matrícula / colegiatura</label><input name="medical_license_number" class="form-control" value="{{ auth()->user()->medical_license_number }}"></div>
                    <div class="col-md-6"><label class="form-label">Teléfono profesional</label><input name="professional_phone" class="form-control" value="{{ auth()->user()->professional_phone }}"></div>
                    <div class="col-md-6"><label class="form-label">Firma / sello (imagen)</label><input name="signature" type="file" accept="image/png,image/jpeg,image/webp" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Ciudad del consultorio</label><input name="clinic_city" class="form-control" value="{{ auth()->user()->clinic_city }}" maxlength="120"></div>
                    <div class="col-md-6"><label class="form-label">Modalidad de atención</label><select name="consultation_mode" class="form-select"><option value="presencial" @selected(auth()->user()->consultation_mode === 'presencial')>Presencial</option><option value="virtual" @selected(auth()->user()->consultation_mode === 'virtual')>Virtual</option><option value="ambas" @selected(auth()->user()->consultation_mode === 'ambas')>Presencial y virtual</option></select></div>
                    <div class="col-12"><label class="form-label">Dirección del consultorio</label><input name="clinic_address" class="form-control" value="{{ auth()->user()->clinic_address }}" maxlength="255"></div>
                    <div class="col-md-5"><label class="form-label">Latitud GPS</label><input name="clinic_latitude" type="number" step="any" min="-90" max="90" class="form-control" value="{{ auth()->user()->clinic_latitude }}"></div>
                    <div class="col-md-5"><label class="form-label">Longitud GPS</label><input name="clinic_longitude" type="number" step="any" min="-180" max="180" class="form-control" value="{{ auth()->user()->clinic_longitude }}"></div>
                    <div class="col-md-2 d-flex align-items-end"><button type="button" id="capture-clinic-location" class="btn btn-outline-primary w-100">Usar GPS</button></div>
                    <div class="col-12 small text-secondary">Permite la ubicación del dispositivo estando en el consultorio. Las coordenadas se usarán para mostrar la ubicación e indicaciones.</div>
                    <div class="col-12"><img id="signature-preview" class="d-none border rounded p-2" alt="Firma o sello cargado" style="max-width:220px;max-height:100px"><div id="signature-current" class="small text-secondary"></div></div>
                    <div class="col-12"><button class="btn btn-primary">Guardar perfil</button></div>
                </form>
            </div></div>
        </section>
    </main>
</div>
<dialog id="evaluation-image-dialog" aria-labelledby="evaluation-image-title">
    <div class="p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
            <h2 id="evaluation-image-title" class="h5 mb-0">Fotografía de la lesión</h2>
            <button type="button" id="close-evaluation-image" class="btn btn-primary">Cerrar y volver</button>
        </div>
        <img id="evaluation-image-preview" class="evaluation-image-preview" alt="Fotografía clínica de la lesión">
    </div>
</dialog>
<dialog id="evolution-comparison-dialog" aria-labelledby="evolution-comparison-title" style="width:min(96vw,1100px);max-width:none;border:0;border-radius:14px;box-shadow:0 20px 70px #0008">
    <div class="p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
            <h2 id="evolution-comparison-title" class="h5 mb-0">Comparación de evolución fotográfica</h2>
            <button type="button" id="close-evolution-comparison" class="btn btn-primary">Cerrar</button>
        </div>
        <div class="row g-3">
            <figure class="col-md-6 mb-0"><img id="comparison-initial-image" class="img-thumbnail w-100" alt="Fotografía inicial" style="height:min(65vh,560px);object-fit:contain"><figcaption id="comparison-initial-caption" class="small text-secondary mt-2"></figcaption></figure>
            <figure class="col-md-6 mb-0"><img id="comparison-followup-image" class="img-thumbnail w-100" alt="Fotografía de seguimiento" style="height:min(65vh,560px);object-fit:contain"><figcaption id="comparison-followup-caption" class="small text-secondary mt-2"></figcaption></figure>
        </div>
    </div>
</dialog>
</body>
</html>
