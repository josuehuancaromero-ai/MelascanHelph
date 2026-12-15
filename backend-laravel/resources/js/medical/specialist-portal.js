const portal = document.querySelector('#specialist-portal');

if (portal) {
    const api = '/api/v1/medical';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const alertBox = document.querySelector('#specialist-alert');
    const today = new Date();
    const localDate = (date) => {
        const adjusted = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
        return adjusted.toISOString().slice(0, 10);
    };
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    }[char]));

    async function request(path, options = {}) {
        const response = await fetch(`${api}${path}`, {
            credentials: 'same-origin',
            ...options,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                ...options.headers,
            },
        });
        let body;
        try {
            body = await response.json();
        } catch {
            if (response.ok) return {};
            body = {};
        }
        if (!response.ok) {
            const errors = body.errors ? Object.values(body.errors).flat().join(' ') : '';
            if (response.status === 401) {
                throw new Error('Sesión expirada o no autenticada. Por favor inicie sesión nuevamente.');
            }
            if (response.status === 403) {
                throw new Error(body.message || 'No tiene permisos de especialista o la sesión activa no corresponde a un médico.');
            }
            throw new Error(errors || body.message || `Error al consultar el servidor (${response.status}).`);
        }
        return body;
    }

    function notify(message, kind = 'success') {
        alertBox.className = `alert alert-${kind}`;
        alertBox.textContent = message;
        alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function displayStatus(status) {
        return ({
            Pendiente: 'Pendiente',
            EnTriaje: 'En triaje',
            EsperandoDoctor: 'En espera',
            EnConsulta: 'En consulta',
            Finalizada: 'Atendido',
            Cancelada: 'Cancelada',
            NoAsistio: 'No asistió',
        })[status] ?? status;
    }

    function setSection(section) {
        document.querySelectorAll('.sp-nav button').forEach((button) => {
            button.classList.toggle('active', button.dataset.section === section);
        });
        document.querySelectorAll('.sp-section').forEach((panel) => {
            panel.classList.toggle('active', panel.dataset.panel === section);
        });
        const titles = {
            overview: 'Dashboard principal',
            consultation: 'Consulta médica',
            history: 'Historia clínica',
            schedule: 'Agenda y horarios',
            reports: 'Reportes e historial',
            profile: 'Perfil profesional',
        };
        document.querySelector('#section-title').textContent = titles[section];
        if (section === 'schedule') {
            loadCalendar().catch((error) => notify(error.message, 'danger'));
            loadSchedules().catch((error) => notify(error.message, 'danger'));
            loadAbsences().catch((error) => notify(error.message, 'danger'));
        } else if (section === 'reports') {
            loadReports().catch((error) => notify(error.message, 'danger'));
        }
    }

    document.querySelector('.sp-nav').addEventListener('click', (event) => {
        const button = event.target.closest('[data-section]');
        if (button) setSection(button.dataset.section);
    });

    const workDate = document.querySelector('#work-date');
    let currentAppointments = [];

    async function loadDashboard() {
        const { data, updated_at: updatedAt } = await request(`/doctor/dashboard?date=${encodeURIComponent(workDate.value)}`);
        const stats = data.stats;
        currentAppointments = data.appointments;
        document.querySelector('#stat-attended').textContent = stats.attended;
        document.querySelector('#stat-waiting').textContent = stats.waiting;
        document.querySelector('#stat-pending').textContent = stats.pending;
        document.querySelector('#stat-next').textContent = stats.next_patient ?? '—';
        document.querySelector('#stat-next-time').textContent = stats.next_time
            ? `Hora programada ${stats.next_time}` : 'Sin pacientes en espera';
        document.querySelector('#live-status').textContent = `Actualizado ${new Date(updatedAt).toLocaleTimeString()}`;
        const rows = document.querySelector('#doctor-queue');
        if (!currentAppointments.length) {
            rows.innerHTML = '<tr><td colspan="5" class="text-center text-secondary py-4">No hay citas para esta fecha.</td></tr>';
            return;
        }
        rows.innerHTML = currentAppointments.map((item) => {
            const time = item.starts_at ? new Date(item.starts_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '—';
            const mainAction = ['Pendiente', 'EsperandoDoctor'].includes(item.status)
                ? `<button class="btn btn-sm btn-primary" data-action="call" data-id="${item.id}">Llamar</button>`
                : item.status === 'EnConsulta'
                    ? `<button class="btn btn-sm btn-outline-primary" data-action="open-consultation" data-id="${item.id}">Abrir ficha</button>`
                    : '';
            const historyAction = `<button class="btn btn-sm btn-link" data-action="patient-history" data-patient-id="${item.patient?.id}">Historia</button>`;
            return `<tr data-id="${item.id}" data-status="${escapeHtml(item.status)}">
                <td class="fw-semibold">${escapeHtml(item.patient?.display_name ?? 'Paciente')}</td>
                <td>${escapeHtml(time)}</td><td>${escapeHtml(item.specialty)}</td>
                <td><span class="sp-chip">${escapeHtml(displayStatus(item.status))}</span></td>
                <td><div class="d-flex gap-1">${mainAction}${historyAction}</div></td></tr>`;
        }).join('');
    }

    document.querySelector('#refresh-dashboard').addEventListener('click', () => loadDashboard().catch((error) => notify(error.message, 'danger')));
    workDate.addEventListener('change', () => loadDashboard().catch((error) => notify(error.message, 'danger')));

    function vitalInputs(item) {
        const values = item.triage ?? {};
        const controls = [
            ['temperatura_c', 'Temperatura °C', values.temperature_c],
            ['frecuencia_cardiaca', 'Pulso / min', values.heart_rate],
            ['frecuencia_respiratoria', 'Respiraciones / min', values.respiratory_rate],
            ['peso_kg', 'Peso kg', values.weight_kg],
            ['altura_cm', 'Talla cm', values.height_cm],
            ['dolor_escala', 'Dolor 0–10', values.pain_scale],
        ];
        return controls.map(([key, label, value]) => `<div><label class="form-label small">${label}</label><input class="form-control" type="number" step="0.1" name="${key}" value="${escapeHtml(value ?? '')}"></div>`).join('');
    }

    async function openConsultation(id) {
        const { data: item } = await request(`/appointments/${id}/clinical-summary`);
        const consult = item.consultation ?? {};
        document.querySelector('#consultation-empty').classList.add('d-none');
        const area = document.querySelector('#consultation-area');
        area.classList.remove('d-none');
        area.dataset.appointmentId = item.id;
        area.dataset.patientId = item.patient?.id ?? '';
        area.innerHTML = `<div class="card sp-card"><div class="card-body p-4 p-xl-5">
            <div class="d-flex justify-content-between flex-wrap gap-2"><div><span class="sp-chip">${escapeHtml(displayStatus(item.status))}</span><h2 class="h4 fw-bold mt-2">${escapeHtml(item.patient?.display_name ?? 'Paciente')}</h2><p class="text-secondary">${escapeHtml(item.specialty)} · ${item.starts_at ? new Date(item.starts_at).toLocaleString() : ''}</p></div><button class="btn btn-outline-secondary" data-action="close-consultation">Cancelar / volver</button></div>
            <h3 class="h6 fw-bold mt-4">Signos vitales de triaje <span class="text-secondary fw-normal">(puedes corregirlos)</span></h3>
            <form id="specialist-vitals-form"><div class="sp-vitals">${vitalInputs(item)}</div><button class="btn btn-sm btn-outline-primary mt-3">Guardar signos corregidos</button></form>
            <form id="specialist-consultation-form" class="row g-3 mt-3">
                <div class="col-12"><h3 class="h6 fw-bold">Anamnesis y diagnóstico</h3></div>
                <div class="col-12"><label class="form-label">Motivo de consulta</label><textarea name="motivo" class="form-control" rows="2">${escapeHtml(item.reason ?? '')}</textarea></div>
                <div class="col-12"><label class="form-label">Evolución y síntomas</label><textarea name="historia_enfermedad" class="form-control" rows="3">${escapeHtml(consult.history ?? '')}</textarea></div>
                <div class="col-12"><label class="form-label">Evaluación médica</label><textarea name="evaluacion" class="form-control" rows="4" required>${escapeHtml(consult.evaluation ?? '')}</textarea></div>
                <div class="col-md-3"><label class="form-label">CIE-10 principal</label><input name="diagnostico_cie10" list="cie10-suggestions" class="form-control" maxlength="10" value="${escapeHtml(consult.diagnosis_code ?? '')}" placeholder="Ej. I10"></div>
                <div class="col-md-9"><label class="form-label">Diagnóstico principal</label><input name="diagnostico_texto" class="form-control" required value="${escapeHtml(consult.diagnosis_text ?? '')}"></div>
                <div class="col-md-3"><label class="form-label">CIE-10 secundario</label><input name="diagnostico_secundario_cie10" list="cie10-suggestions" class="form-control" maxlength="10" value="${escapeHtml(consult.secondary_diagnosis_code ?? '')}"></div>
                <div class="col-md-9"><label class="form-label">Diagnóstico secundario</label><input name="diagnostico_secundario_texto" class="form-control" value="${escapeHtml(consult.secondary_diagnosis_text ?? '')}"></div>
                <div class="col-12"><label class="form-label">Plan de tratamiento</label><textarea name="plan" class="form-control" rows="3">${escapeHtml(consult.plan ?? '')}</textarea></div>
                <div class="col-12"><h3 class="h6 fw-bold mt-2">Rutina y próxima cita de control</h3></div>
                <div class="col-md-6"><label class="form-label">Tratamiento / producto</label><input name="treatment_name" class="form-control" maxlength="180" value="${escapeHtml(consult.treatment_name ?? '')}" placeholder="Nombre indicado por el especialista"></div>
                <div class="col-md-6"><label class="form-label">Instrucciones para el paciente</label><input name="treatment_instructions" class="form-control" maxlength="4000" value="${escapeHtml(consult.treatment_instructions ?? '')}" placeholder="Dosis y forma de aplicación"></div>
                <div class="col-md-4"><label class="form-label">Inicio de rutina</label><input name="treatment_starts_on" type="date" class="form-control" value="${escapeHtml(consult.treatment_starts_on ?? '')}"></div>
                <div class="col-md-4"><label class="form-label">Fin de rutina (opcional)</label><input name="treatment_ends_on" type="date" class="form-control" value="${escapeHtml(consult.treatment_ends_on ?? '')}"></div>
                <div class="col-md-4"><label class="form-label">Fecha de control</label><input name="follow_up_on" type="date" min="${localDate(new Date())}" class="form-control" value="${escapeHtml(consult.follow_up_on ?? '')}"></div>
                <div class="col-12 d-flex flex-wrap gap-3">
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="routine_am" id="routine-am" value="1" ${consult.routine_am ? 'checked' : ''}><label class="form-check-label" for="routine-am">Recordatorio web de mañana (AM)</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="routine_pm" id="routine-pm" value="1" ${consult.routine_pm ? 'checked' : ''}><label class="form-check-label" for="routine-pm">Recordatorio web de noche (PM)</label></div>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2"><button class="btn btn-outline-primary">Guardar evaluación</button><button type="button" class="btn btn-primary" data-action="finalize" data-id="${item.id}">Guardar y finalizar consulta</button></div>
            </form>
            <datalist id="cie10-suggestions">
                <option value="C43.9">Melanoma</option>
                <option value="C44.91">Carcinoma basocelular</option>
                <option value="L57.0">Queratosis actínica</option>
                <option value="L82.1">Queratosis seborreica benigna</option>
                <option value="D22.9">Nevus melanocítico común</option>
                <option value="D23.9">Dermatofibroma</option>
                <option value="D18.00">Lesión vascular (hemangioma)</option>
                <option value="L70.9">Acné</option>
                <option value="L30.9">Eczema / dermatitis</option>
                <option value="L40.9">Psoriasis</option>
            </datalist>
            <hr class="my-4"><div class="d-flex flex-wrap gap-2"><button class="btn btn-sm btn-outline-secondary" data-action="add-prescription">+ Receta</button><button class="btn btn-sm btn-outline-secondary" data-action="add-order">+ Laboratorio / imágenes</button><button class="btn btn-sm btn-outline-secondary" data-action="add-certificate">+ Certificado</button></div><div id="specialist-document-form-container" class="mt-3"></div>
        </div></div>`;
        setSection('consultation');
    }

    function consultationPayload(form) {
        const values = Object.fromEntries(new FormData(form));
        values.routine_am = form.elements.routine_am.checked;
        values.routine_pm = form.elements.routine_pm.checked;
        return values;
    }

    document.querySelector('#call-next').addEventListener('click', async () => {
        const next = currentAppointments.find((item) => ['Pendiente', 'EsperandoDoctor'].includes(item.status));
        if (!next) {
            notify('No hay pacientes en espera para llamar.', 'info');
            return;
        }
        try {
            await request(`/appointments/${next.id}/call`, { method: 'POST', body: '{}' });
            await openConsultation(next.id);
            await loadDashboard();
        } catch (error) { notify(error.message, 'danger'); }
    });

    document.querySelector('#doctor-queue').addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) return;
        try {
            if (button.dataset.action === 'call') {
                await request(`/appointments/${button.dataset.id}/call`, { method: 'POST', body: '{}' });
                await openConsultation(button.dataset.id);
                await loadDashboard();
            } else if (button.dataset.action === 'open-consultation') {
                await openConsultation(button.dataset.id);
            } else if (button.dataset.action === 'patient-history') {
                await loadPatientHistory(button.dataset.patientId);
            }
        } catch (error) { notify(error.message, 'danger'); }
    });

    document.querySelector('#consultation-area').addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) return;
        const area = document.querySelector('#consultation-area');
        const id = area.dataset.appointmentId;
        if (button.dataset.action === 'close-consultation') {
            setSection('overview');
            return;
        }
        if (button.dataset.action === 'finalize') {
            try {
                const form = document.querySelector('#specialist-consultation-form');
                const values = consultationPayload(form);
                await request(`/appointments/${id}/consultation`, { method: 'PUT', body: JSON.stringify(values) });
                await request(`/appointments/${id}/complete`, { method: 'POST', body: '{}' });
                notify('Consulta finalizada y registrada en la historia clínica.');
                area.classList.add('d-none');
                document.querySelector('#consultation-empty').classList.remove('d-none');
                setSection('overview');
                await loadDashboard();
            } catch (error) { notify(error.message, 'danger'); }
            return;
        }
        if (button.dataset.action.startsWith('add-')) showDocumentForm(button.dataset.action);
    });

    document.querySelector('#consultation-area').addEventListener('submit', async (event) => {
        event.preventDefault();
        const id = document.querySelector('#consultation-area').dataset.appointmentId;
        try {
            if (event.target.id === 'specialist-vitals-form') {
                const values = Object.fromEntries(new FormData(event.target));
                for (const key of Object.keys(values)) if (values[key] === '') values[key] = null;
                await request(`/appointments/${id}/triage`, { method: 'PUT', body: JSON.stringify(values) });
                notify('Signos vitales corregidos.');
            } else if (event.target.id === 'specialist-consultation-form') {
                await request(`/appointments/${id}/consultation`, { method: 'PUT', body: JSON.stringify(consultationPayload(event.target)) });
                notify('Anamnesis y diagnóstico guardados.');
            } else if (event.target.id === 'specialist-document-form') {
                await submitDocument(event.target);
            }
        } catch (error) { notify(error.message, 'danger'); }
    });

    function showDocumentForm(action) {
        const form = document.querySelector('#specialist-document-form-container');
        if (action === 'add-prescription') {
            form.innerHTML = `<form id="specialist-document-form" data-type="prescription" class="row g-2 border rounded p-3">
                <h3 class="h6 fw-bold">Prescripción médica</h3>
                <div class="col-md-6"><label class="form-label">Fármaco</label><input name="medicamento" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Concentración / presentación</label><input name="concentracion" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Dosis</label><input name="dosis" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">Vía</label><input name="via" class="form-control" placeholder="Oral"></div>
                <div class="col-md-3"><label class="form-label">Frecuencia</label><input name="frecuencia" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">Duración</label><input name="duracion" class="form-control" required></div>
                <div class="col-12"><button class="btn btn-sm btn-primary">Emitir receta</button></div></form>`;
        } else if (action === 'add-order') {
            form.innerHTML = `<form id="specialist-document-form" data-type="order" class="row g-2 border rounded p-3">
                <h3 class="h6 fw-bold">Estudio complementario</h3>
                <div class="col-md-4"><label class="form-label">Tipo</label><select name="tipo" class="form-select"><option>Laboratorio</option><option>Imagen</option></select></div>
                <div class="col-md-8"><label class="form-label">Análisis / estudio</label><input name="nombre" class="form-control" required placeholder="Hemograma, ecografía…"></div>
                <div class="col-12"><label class="form-label">Indicación clínica</label><textarea name="indicacion_clinica" class="form-control"></textarea></div>
                <div class="col-12"><button class="btn btn-sm btn-primary">Emitir orden</button></div></form>`;
        } else {
            form.innerHTML = `<form id="specialist-document-form" data-type="certificate" class="row g-2 border rounded p-3">
                <h3 class="h6 fw-bold">Certificado / reposo</h3>
                <div class="col-md-4"><label class="form-label">Tipo</label><input name="tipo" value="Reposo" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Desde</label><input name="desde" type="date" value="${localDate(today)}" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Días autorizados</label><input name="dias_autorizados" type="number" min="1" max="365" class="form-control" required></div>
                <div class="col-12"><label class="form-label">Observaciones</label><textarea name="observaciones" class="form-control"></textarea></div>
                <div class="col-12"><button class="btn btn-sm btn-primary">Emitir certificado PDF</button></div></form>`;
        }
    }

    async function submitDocument(form) {
        const id = document.querySelector('#consultation-area').dataset.appointmentId;
        const values = Object.fromEntries(new FormData(form));
        if (form.dataset.type === 'prescription') {
            await request(`/appointments/${id}/prescriptions`, { method: 'POST', body: JSON.stringify({ items: [{
                medicamento: values.medicamento, concentracion: values.concentracion || null,
                dosis: values.dosis, via: values.via || null, frecuencia: values.frecuencia, duracion: values.duracion,
            }] }) });
        } else if (form.dataset.type === 'order') {
            await request(`/appointments/${id}/orders`, { method: 'POST', body: JSON.stringify({
                tipo: values.tipo, indicacion_clinica: values.indicacion_clinica || null,
                items: [{ nombre: values.nombre }],
            }) });
        } else {
            await request(`/appointments/${id}/certificate`, { method: 'POST', body: JSON.stringify(values) });
        }
        document.querySelector('#specialist-document-form-container').innerHTML = '';
        notify('Documento clínico emitido.');
    }

    document.querySelector('#patient-search-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            const { data } = await request(`/doctor/patients?q=${encodeURIComponent(document.querySelector('#patient-search').value)}`);
            const results = document.querySelector('#patient-search-results');
            results.innerHTML = data.length ? data.map((patient) => `<div class="sp-patient-row d-flex justify-content-between align-items-center gap-2"><div><strong>${escapeHtml(patient.display_name)}</strong><div class="small text-secondary">Documento ${escapeHtml(patient.document)} · Expediente ${patient.id}</div></div><button class="btn btn-sm btn-outline-primary" data-action="history" data-patient-id="${patient.id}">Abrir historia</button></div>`).join('') : '<p class="text-secondary">No se encontraron pacientes.</p>';
        } catch (error) { notify(error.message, 'danger'); }
    });

    document.querySelector('#patient-search-results').addEventListener('click', (event) => {
        const button = event.target.closest('[data-action="history"]');
        if (button) loadPatientHistory(button.dataset.patientId).catch((error) => notify(error.message, 'danger'));
    });

    async function loadPatientHistory(patientId) {
        setSection('history');
        const history = await request(`/doctor/patients/${patientId}/history`);
        const patient = history.patient;
        const answerLabels = [
            ['asymmetry', 'Asimetría'],
            ['irregular_borders', 'Bordes irregulares'],
            ['multiple_colors', 'Varios colores'],
            ['diameter', 'Diámetro aumentado'],
            ['evolution', 'Evolución'],
            ['warning_symptoms', 'Síntomas de alarma'],
            ['family_history', 'Antecedentes familiares'],
        ];
        const melascanHtml = history.evaluations?.length
            ? history.evaluations.map((evaluation) => {
                const aiResult = evaluation.ai_result && Object.keys(evaluation.ai_result).length
                    ? `<details class="mt-2"><summary class="small fw-semibold">Ver resultado del análisis de imagen</summary><pre class="small bg-light border rounded p-2 mt-2 text-wrap">${escapeHtml(JSON.stringify(evaluation.ai_result, null, 2))}</pre></details>`
                    : '';
                const aiStatus = {
                    no_aplica: 'No se analizó una imagen',
                    pendiente: 'Análisis de imagen pendiente',
                    procesando: 'Análisis de imagen en proceso',
                    completado: 'Análisis de imagen completado',
                    error: 'No se pudo completar el análisis de imagen',
                }[evaluation.ai_status] ?? 'Estado de análisis no disponible';
                const evolutionPhotos = evaluation.evolution_photos ?? [];
                const photoCard = (url, label, alt) => `<figure class="mb-0" style="width:min(100%,190px)">
                    <button type="button" class="btn p-0 border-0 w-100" data-action="show-evaluation-image" data-image-url="${escapeHtml(url)}" aria-label="Ampliar ${escapeHtml(alt)}">
                        <img src="${escapeHtml(url)}" alt="${escapeHtml(alt)}" class="img-thumbnail w-100" loading="lazy" style="height:140px;object-fit:cover">
                    </button><figcaption class="small text-secondary mt-1">${escapeHtml(label)}</figcaption>
                </figure>`;
                const photoGallery = evaluation.image_url || evolutionPhotos.length
                    ? `<div class="mt-3"><strong class="small">Seguimiento fotográfico</strong><div class="d-flex flex-wrap gap-3 mt-2">
                        ${evaluation.image_url ? photoCard(evaluation.image_url, 'Foto inicial', 'Fotografía inicial de la lesión') : ''}
                        ${evolutionPhotos.map((photo) => {
                            const date = photo.taken_at ? new Date(`${photo.taken_at}T12:00:00`).toLocaleDateString() : '';
                            const label = `${date ? `Evolución · ${date}` : 'Foto de evolución'}${photo.caption ? ` · ${photo.caption}` : ''}`;
                            const compareButton = evaluation.image_url
                                ? `<button type="button" class="btn btn-sm btn-outline-primary mt-2" data-action="compare-evolution" data-initial-url="${escapeHtml(evaluation.image_url)}" data-initial-label="Foto inicial · ${escapeHtml(evaluation.date ? new Date(evaluation.date).toLocaleDateString() : '')}" data-followup-url="${escapeHtml(photo.image_url)}" data-followup-label="${escapeHtml(label)}">Comparar con foto inicial</button>`
                                : '';
                            return `<div>${photoCard(photo.image_url, label, `Fotografía de evolución ${date}`)}${compareButton}</div>`;
                        }).join('')}
                    </div></div>`
                    : '<p class="small text-secondary mt-2 mb-0">No se adjuntaron fotografías para esta evaluación.</p>';
                return `<article class="border rounded p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between gap-2">
                        <div><h4 class="h6 fw-bold mb-1">Evaluación MELASCAN · ${escapeHtml(evaluation.risk_level ?? 'Sin clasificación')}</h4>
                        <div class="small text-secondary">${evaluation.date ? new Date(evaluation.date).toLocaleString() : ''}${evaluation.location ? ` · Lesión: ${escapeHtml(evaluation.location)}` : ''}</div></div>
                        <span class="badge text-bg-light align-self-start">Puntaje ${escapeHtml(evaluation.score ?? '—')} / 5</span>
                    </div>
                    <div class="row g-2 mt-2">${answerLabels.map(([key, label]) => `<div class="col-sm-6 col-lg-4 small"><strong>${label}:</strong> ${Number(evaluation.answers?.[key]) === 1 ? 'Sí' : 'No'}</div>`).join('')}</div>
                    ${photoGallery}
                    <div class="small mt-1"><strong>Análisis de imagen:</strong> ${escapeHtml(aiStatus)}${evaluation.ai_processed_at ? ` · ${new Date(evaluation.ai_processed_at).toLocaleString()}` : ''}</div>
                    ${aiResult}
                    <p class="small text-secondary mt-2 mb-0">Resultado de orientación y triaje automatizado; no constituye un diagnóstico médico definitivo.</p>
                </article>`;
            }).join('')
            : '<p class="text-secondary">Este paciente no tiene evaluaciones MELASCAN registradas.</p>';

        document.querySelector('#patient-timeline').innerHTML = `<div class="border rounded p-3 bg-light mb-3"><strong>${escapeHtml(patient.name)}</strong><div class="small">Documento ${escapeHtml(patient.document)} · Nacimiento ${escapeHtml(patient.birth_date ?? '—')}</div><div class="small mt-1">Alergias: ${escapeHtml(patient.allergies ?? 'No registradas')}</div><div class="small">Antecedentes: ${escapeHtml(patient.background ?? 'No registrados')}</div></div>
            <section class="mb-4"><h3 class="h6 fw-bold">Evaluaciones MELASCAN</h3>${melascanHtml}</section>
            <form id="attachment-upload" data-patient-id="${patient.id}" class="row g-2 border rounded p-3 mb-3">
                <div class="col-md-4"><label class="form-label">Adjuntar resultado</label><select name="category" class="form-select"><option>Laboratorio</option><option>Imagen</option><option>Otro</option></select></div>
                <div class="col-md-6"><label class="form-label">Archivo (PDF o imagen, máx. 10 MB)</label><input name="file" type="file" accept=".pdf,image/png,image/jpeg,image/webp" class="form-control" required></div>
                <div class="col-md-2 align-self-end"><button class="btn btn-outline-primary">Subir</button></div>
            </form>
            <h3 class="h6 fw-bold">Resultados y documentos adjuntos</h3>
            <div class="mb-4">${history.attachments?.length ? history.attachments.map((attachment) => `<div class="d-flex justify-content-between border-bottom py-2"><span>${escapeHtml(attachment.category)} · ${escapeHtml(attachment.name)}</span><a href="${escapeHtml(attachment.download_url)}" target="_blank" rel="noopener">Descargar</a></div>`).join('') : '<p class="small text-secondary">No hay archivos adjuntos anteriores.</p>'}</div>
            <h3 class="h6 fw-bold">Línea de tiempo clínica</h3>
            ${history.timeline.length ? history.timeline.map((item) => `<article class="border-start border-3 ps-3 py-2 mb-3" style="border-color:#1767a5!important">
                <div class="d-flex justify-content-between gap-2"><strong>${escapeHtml(item.diagnosis)}</strong><span class="small text-secondary">${item.date ? new Date(item.date).toLocaleString() : ''}</span></div>
                <div class="small text-secondary">${escapeHtml(item.specialty)} · Dr(a). ${escapeHtml(item.doctor)} ${item.diagnosis_code ? `· CIE-10 ${escapeHtml(item.diagnosis_code)}` : ''}</div>
                <p class="small mt-2 mb-2">${escapeHtml(item.evaluation)}</p>
                ${item.treatment_name || item.follow_up_on ? `<p class="small mb-2">${item.treatment_name ? `Rutina: ${escapeHtml(item.treatment_name)} · adherencia registrada ${escapeHtml(item.adherence_percent)}%` : ''}${item.follow_up_on ? `${item.treatment_name ? ' · ' : ''}Control indicado: ${escapeHtml(item.follow_up_on)}` : ''}</p>` : ''}
                ${item.prescriptions.map((prescription) => `<div class="small">Receta emitida · <a href="${escapeHtml(prescription.pdf_url)}" target="_blank" rel="noopener">Ver / descargar PDF</a></div>`).join('')}
                ${item.orders.map((order) => `<div class="small">${escapeHtml(order.type)}: ${escapeHtml(order.items.join(', '))}</div>`).join('')}
                ${item.certificate ? `<div class="small">Certificado ${escapeHtml(item.certificate.number)} · <a href="${escapeHtml(item.certificate.pdf_url)}" target="_blank" rel="noopener">Descargar PDF</a></div>` : ''}
            </article>`).join('') : '<p class="text-secondary">Todavía no hay consultas registradas.</p>'}`;
    }

    const evaluationImageDialog = document.querySelector('#evaluation-image-dialog');
    const evaluationImagePreview = document.querySelector('#evaluation-image-preview');
    const closeEvaluationImage = () => {
        evaluationImageDialog.close();
        evaluationImagePreview.removeAttribute('src');
    };

    document.querySelector('#patient-timeline').addEventListener('click', (event) => {
        const compareButton = event.target.closest('[data-action="compare-evolution"]');
        if (compareButton) {
            document.querySelector('#comparison-initial-image').src = compareButton.dataset.initialUrl;
            document.querySelector('#comparison-followup-image').src = compareButton.dataset.followupUrl;
            document.querySelector('#comparison-initial-caption').textContent = compareButton.dataset.initialLabel;
            document.querySelector('#comparison-followup-caption').textContent = compareButton.dataset.followupLabel;
            document.querySelector('#evolution-comparison-dialog').showModal();
            return;
        }
        const button = event.target.closest('[data-action="show-evaluation-image"]');
        if (!button) return;

        evaluationImagePreview.src = button.dataset.imageUrl;
        evaluationImageDialog.showModal();
    });
    document.querySelector('#close-evaluation-image').addEventListener('click', closeEvaluationImage);
    evaluationImageDialog.addEventListener('click', (event) => {
        if (event.target === evaluationImageDialog) closeEvaluationImage();
    });
    evaluationImageDialog.addEventListener('close', () => evaluationImagePreview.removeAttribute('src'));
    const evolutionComparisonDialog = document.querySelector('#evolution-comparison-dialog');
    const closeEvolutionComparison = () => {
        evolutionComparisonDialog.close();
        document.querySelector('#comparison-initial-image').removeAttribute('src');
        document.querySelector('#comparison-followup-image').removeAttribute('src');
    };
    document.querySelector('#close-evolution-comparison').addEventListener('click', closeEvolutionComparison);
    evolutionComparisonDialog.addEventListener('click', (event) => {
        if (event.target === evolutionComparisonDialog) closeEvolutionComparison();
    });

    document.querySelector('#patient-timeline').addEventListener('submit', async (event) => {
        if (event.target.id !== 'attachment-upload') return;
        event.preventDefault();
        const formData = new FormData(event.target);
        try {
            const response = await fetch(`${api}/doctor/patients/${event.target.dataset.patientId}/attachments`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: formData,
            });
            const body = await response.json();
            if (!response.ok) {
                throw new Error(body.message || (body.errors ? Object.values(body.errors).flat().join(' ') : 'No se pudo subir el archivo.'));
            }
            await loadPatientHistory(event.target.dataset.patientId);
            notify('Archivo clínico subido de forma privada.');
        } catch (error) { notify(error.message, 'danger'); }
    });

    document.querySelector('#schedule-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.target;
        const raw = Object.fromEntries(new FormData(form));
        const weekdays = new FormData(form).getAll('weekdays[]').map(Number);
        if (!weekdays.length) {
            notify('Selecciona al menos un día de atención.', 'danger');
            return;
        }
        const payload = {
            specialty: raw.specialty,
            weekdays,
            start_time: raw.start_time,
            end_time: raw.end_time, duration_minutes: Number(raw.duration_minutes),
            valid_from: raw.valid_from, valid_until: raw.valid_until || null, site: raw.site || null,
        };
        try {
            await request('/schedules', { method: 'POST', body: JSON.stringify(payload) });
            notify('Horario de atención guardado.');
            form.querySelectorAll('input[name="weekdays[]"]').forEach((checkbox) => {
                checkbox.checked = false;
            });
            await Promise.all([loadSchedules(), loadCalendar()]);
        } catch (error) { notify(error.message, 'danger'); }
    });

    document.querySelector('#absence-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const raw = Object.fromEntries(new FormData(event.target));
        try {
            await request('/doctor/absences', { method: 'POST', body: JSON.stringify({
                starts_on: raw.starts_on, ends_on: raw.ends_on, reason: raw.reason || null,
            }) });
            notify('Ausencia registrada; esos días ya no ofrecerán horarios.');
            event.target.reset();
            await loadAbsences();
        } catch (error) { notify(error.message, 'danger'); }
    });

    let calendarMode = 'day';
    let validityCalendarPage = 1;
    document.querySelectorAll('.calendar-mode').forEach((button) => button.addEventListener('click', () => {
        document.querySelectorAll('.calendar-mode').forEach((item) => item.classList.toggle('active', item === button));
        calendarMode = button.dataset.mode;
        validityCalendarPage = 1;
        loadCalendar().catch((error) => notify(error.message, 'danger'));
    }));

    function calendarRange() {
        const selected = new Date(`${workDate.value}T12:00:00`);
        let start = new Date(selected);
        let end = new Date(selected);
        if (calendarMode === 'week') {
            const weekday = (start.getDay() + 6) % 7;
            start.setDate(start.getDate() - weekday);
            end = new Date(start);
            end.setDate(end.getDate() + 6);
        } else if (calendarMode === 'month') {
            start = new Date(selected.getFullYear(), selected.getMonth(), 1);
            end = new Date(selected.getFullYear(), selected.getMonth() + 1, 0);
        }
        return { from: localDate(start), to: localDate(end) };
    }

    async function loadCalendar() {
        const schedulesRequest = request('/doctor/schedules');
        let appointments;
        let schedules;
        let rangeLabel;
        let paginationHtml = '';
        if (calendarMode === 'validity') {
            const [{ data, meta }, scheduleResponse] = await Promise.all([
                request(`/doctor/calendar/validity?page=${validityCalendarPage}`),
                schedulesRequest,
            ]);
            appointments = data;
            schedules = scheduleResponse.data;
            rangeLabel = meta.total
                ? `Vigencia de horarios · ${meta.from} — ${meta.to ?? 'sin fecha de término'} · ${meta.total} cita(s)`
                : 'No hay citas programadas durante la vigencia de los horarios.';
            if (meta.last_page > 1) {
                paginationHtml = `<div class="d-flex justify-content-between align-items-center mt-3">
                    <button class="btn btn-sm btn-outline-secondary" data-action="validity-page" data-page="${meta.current_page - 1}" ${meta.current_page <= 1 ? 'disabled' : ''}>Anterior</button>
                    <span class="small text-secondary">Página ${meta.current_page} de ${meta.last_page}</span>
                    <button class="btn btn-sm btn-outline-secondary" data-action="validity-page" data-page="${meta.current_page + 1}" ${meta.current_page >= meta.last_page ? 'disabled' : ''}>Siguiente</button>
                </div>`;
            }
        } else {
            const range = calendarRange();
            const query = new URLSearchParams(range);
            const [{ data }, scheduleResponse] = await Promise.all([
                request(`/doctor/calendar?${query}`),
                schedulesRequest,
            ]);
            appointments = data;
            schedules = scheduleResponse.data;
            rangeLabel = `Citas (${calendarMode}) · ${range.from} — ${range.to}`;
        }
        const days = new Map();
        for (const appointment of appointments) {
            const date = appointment.starts_at.slice(0, 10);
            if (!days.has(date)) days.set(date, []);
            days.get(date).push(appointment);
        }
        const calendar = document.querySelector('#schedule-calendar');
        const appointmentHtml = [...days.entries()].map(([date, entries]) => `<div class="border rounded p-3 mb-2"><strong>${new Date(`${date}T12:00:00`).toLocaleDateString()}</strong>${entries.map((item) => `<div class="small mt-2">${new Date(item.starts_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })} · ${escapeHtml(item.patient?.display_name)} · ${escapeHtml(displayStatus(item.status))}</div>`).join('')}</div>`).join('');
        const scheduleHtml = schedules.map((item) => `<div class="border rounded p-2 mb-2 d-flex justify-content-between gap-2"><span class="small">${['', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'][item.dia_semana]} · ${escapeHtml(item.hora_inicio.slice(0, 5))}–${escapeHtml(item.hora_fin.slice(0, 5))} · ${escapeHtml(item.especialidad)} (${item.duracion_minutos} min)</span>${item.activo ? `<button class="btn btn-sm btn-outline-danger" data-action="deactivate-schedule" data-id="${item.id}">Desactivar</button>` : '<span class="sp-chip">Inactivo</span>'}</div>`).join('');
        const emptyAppointments = calendarMode === 'validity'
            ? 'Aún no hay citas registradas dentro de la vigencia de tus horarios.'
            : 'Sin citas en este período.';
        calendar.innerHTML = `<div class="text-secondary small mb-2">${escapeHtml(rangeLabel)}</div>${appointmentHtml || `<p class="small text-secondary">${emptyAppointments}</p>`}${paginationHtml}<h3 class="h6 fw-bold mt-3">Bloques de disponibilidad</h3>${scheduleHtml || '<p class="small text-secondary">Aún no hay horarios configurados.</p>'}`;
    }

    document.querySelector('#schedule-calendar').addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action="deactivate-schedule"]');
        const pageButton = event.target.closest('[data-action="validity-page"]');
        if (pageButton && !pageButton.disabled) {
            validityCalendarPage = Number(pageButton.dataset.page);
            loadCalendar().catch((error) => notify(error.message, 'danger'));
            return;
        }
        if (!button || !confirm('¿Desactivar este bloque horario?')) return;
        try {
            await request(`/doctor/schedules/${button.dataset.id}`, { method: 'DELETE' });
            notify('Horario desactivado.');
            await loadCalendar();
        } catch (error) { notify(error.message, 'danger'); }
    });

    async function loadSchedules() {
        const { data } = await request('/doctor/schedules');
        if (data.length) document.querySelector('#schedule-form [name="specialty"]').value ||= data[0].especialidad;
    }

    async function loadAbsences() {
        const { data } = await request('/doctor/absences');
        document.querySelector('#absence-list').innerHTML = data.length
            ? data.map((item) => `<div class="small border-bottom py-2">${escapeHtml(item.starts_on)} — ${escapeHtml(item.ends_on)} · ${escapeHtml(item.reason || 'Ausencia')}</div>`).join('')
            : '<span class="small text-secondary">No hay ausencias registradas.</span>';
    }

    const reportFilter = document.querySelector('#report-filter');
    const reportResults = document.querySelector('#report-results');
    const reportFilterButton = document.querySelector('#report-filter-submit');

    reportFilter.addEventListener('submit', async (event) => {
        event.preventDefault();
        reportFilterButton.disabled = true;
        reportFilterButton.textContent = 'Filtrando…';
        try {
            await loadReports();
        } catch (error) {
            reportResults.innerHTML = `<p class="text-danger" role="alert">${escapeHtml(error.message)}</p>`;
            notify(error.message, 'danger');
        } finally {
            reportFilterButton.disabled = false;
            reportFilterButton.textContent = 'Filtrar';
        }
    });

    async function loadReports() {
        const form = Object.fromEntries(new FormData(reportFilter));
        if (form.from && form.to && form.from > form.to) {
            throw new Error('La fecha “Desde” no puede ser posterior a “Hasta”.');
        }
        const params = new URLSearchParams();
        if (form.from) params.set('from', form.from);
        if (form.to) params.set('to', form.to);
        reportResults.innerHTML = '<p class="text-secondary" role="status">Cargando historial…</p>';
        const { data } = await request(`/doctor/reports?${params}`);
        if (!Array.isArray(data)) {
            throw new Error('El servidor devolvió un historial con formato inválido.');
        }
        reportResults.innerHTML = data.length
            ? `<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Fecha</th><th>Paciente</th><th>Diagnóstico</th><th>Documentos</th></tr></thead><tbody>${data.map((item) => `<tr><td>${item.date ? new Date(item.date).toLocaleString() : ''}</td><td>${escapeHtml(item.patient)}</td><td>${escapeHtml(item.diagnosis)}</td><td class="d-flex gap-2 flex-wrap">${item.prescriptions.map((prescription) => `<a href="${escapeHtml(prescription.pdf_url)}" target="_blank" rel="noopener">Receta PDF</a>`).join('')}${item.certificate ? `<a href="${escapeHtml(item.certificate.pdf_url)}" target="_blank" rel="noopener">Certificado PDF</a>` : ''}</td></tr>`).join('')}</tbody></table></div>`
            : '<p class="text-secondary">No hay consultas cerradas en ese rango.</p>';
    }

    document.querySelector('#professional-profile-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const response = await fetch(`${api}/doctor/profile`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body: new FormData(event.target),
        });
        let body;
        try {
            body = await response.json();
        } catch {
            body = {};
        }
        if (!response.ok) {
            if (response.status === 401) {
                notify('Sesión expirada o no autenticada. Por favor inicie sesión nuevamente.', 'danger');
                return;
            }
            if (response.status === 403) {
                notify(body.message || 'No tiene permisos de especialista o la sesión activa no corresponde a un médico.', 'danger');
                return;
            }
            notify(body.message || (body.errors ? Object.values(body.errors).flat().join(' ') : 'No se pudo guardar el perfil.'), 'danger');
            return;
        }
        document.querySelector('#specialist-portal .sp-user .fw-bold').textContent = body.data.name;
        document.querySelector('#specialist-portal .sp-user .small').textContent = body.data.professional_specialty || 'Especialista';
        document.querySelector('#signature-current').textContent = body.data.signature_url ? 'Sello actualizado.' : 'No hay sello cargado.';
        document.querySelector('#professional-profile-form').dataset.signatureUrl = body.data.signature_url ?? '';
        notify('Perfil profesional actualizado.');
    });

    document.querySelector('#capture-clinic-location').addEventListener('click', () => {
        if (!navigator.geolocation) {
            notify('Este navegador no permite obtener la ubicación GPS.', 'danger');
            return;
        }
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                const form = document.querySelector('#professional-profile-form');
                form.elements.clinic_latitude.value = coords.latitude.toFixed(7);
                form.elements.clinic_longitude.value = coords.longitude.toFixed(7);
                notify('Ubicación capturada. Guarda el perfil para compartirla con tus pacientes.');
            },
            (error) => notify(`No se pudo obtener la ubicación: ${error.message}`, 'danger'),
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    });

    document.querySelector('#professional-profile-form [name="signature"]').addEventListener('change', (event) => {
        const file = event.target.files[0];
        if (!file) return;
        const preview = document.querySelector('#signature-preview');
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
    });

    const currentSignature = document.querySelector('#professional-profile-form').dataset.signatureUrl;
    if (currentSignature) {
        const preview = document.querySelector('#signature-preview');
        preview.src = currentSignature;
        preview.classList.remove('d-none');
        document.querySelector('#signature-current').textContent = 'Sello profesional actual.';
    } else {
        document.querySelector('#signature-current').textContent = 'Aún no hay sello gráfico cargado.';
    }

    loadDashboard().catch((error) => notify(error.message, 'danger'));
    window.setInterval(() => loadDashboard().catch((error) => {
        document.querySelector('#live-status').textContent = 'Sin conexión';
        notify(error.message, 'warning');
    }), 12000);
}
