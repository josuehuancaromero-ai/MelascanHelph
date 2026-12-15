const root = document.querySelector('#medical-app');

if (root) {
    const role = root.dataset.role;
    const api = '/api/v1/medical';
    const list = document.querySelector('#appointment-list');
    const alertBox = document.querySelector('#medical-alert');
    const detailPanel = document.querySelector('#detail-panel');
    const detailContent = document.querySelector('#detail-content');
    const emptyDetail = document.querySelector('#empty-detail');
    const selectedDate = document.querySelector('#appointment-date');
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    let selectedAppointment = null;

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
                'X-CSRF-TOKEN': token,
                ...options.headers,
            },
        });
        let body;
        try {
            body = await response.json();
        } catch {
            if (response.ok) throw new Error('El servidor devolvió una respuesta inválida.');
            body = {};
        }
        if (!response.ok) {
            const validation = body.errors ? Object.values(body.errors).flat().join(' ') : '';
            throw new Error(validation || body.message || `La solicitud falló (${response.status}).`);
        }
        return body;
    }

    function notify(message, kind = 'success') {
        alertBox.className = `alert alert-${kind}`;
        alertBox.textContent = message;
    }

    function appointmentCard(item, actions = '') {
        const date = item.starts_at ? new Date(item.starts_at).toLocaleString() : '';
        return `<article class="medical-appointment">
            <div class="d-flex justify-content-between gap-2">
                <strong>${escapeHtml(item.patient?.display_name ?? 'Paciente')}</strong>
                <span class="badge text-bg-light">${escapeHtml(item.status)}</span>
            </div>
            <div class="small text-secondary mt-2">${escapeHtml(date)} · ${escapeHtml(item.specialty)}</div>
            <div class="small text-secondary">Dr(a). ${escapeHtml(item.doctor?.name ?? '')}</div>
            <div class="d-flex gap-2 flex-wrap mt-3">${actions}</div>
        </article>`;
    }

    async function loadAppointments() {
        const date = selectedDate.value;
        const params = new URLSearchParams({ date });
        if (role === 'doctor') params.set('status', 'EnConsulta');
        const { data } = role === 'doctor'
            ? await loadDoctorAppointments(date)
            : await request(`/appointments?${params}`);

        let visible = data;
        if (role === 'nurse') visible = data.filter((item) => ['Pendiente', 'EnTriaje'].includes(item.status));
        if (role === 'reception') visible = data.filter((item) => ['Pendiente', 'EnTriaje', 'EsperandoDoctor'].includes(item.status));

        if (!visible.length) {
            list.innerHTML = '<p class="text-secondary mb-0">No hay pacientes en esta lista para la fecha seleccionada.</p>';
            return;
        }

        list.innerHTML = visible.map((item) => {
            let buttons = '';
            if (['reception', 'admin'].includes(role) && item.status === 'Pendiente' && !item.checked_in_at) {
                buttons = `<button class="btn btn-sm btn-outline-primary" data-action="check-in" data-id="${item.id}">Registrar llegada</button>`;
            } else if (['nurse', 'admin'].includes(role) && item.status === 'Pendiente' && item.checked_in_at) {
                buttons = `<button class="btn btn-sm btn-primary" data-action="start-triage" data-id="${item.id}">Iniciar triaje</button>`;
            } else if (['nurse', 'admin'].includes(role) && item.status === 'EnTriaje') {
                buttons = `<button class="btn btn-sm btn-primary" data-action="triage" data-id="${item.id}">Abrir triaje</button>`;
            } else if (['doctor', 'admin'].includes(role)) {
                buttons = item.status === 'EsperandoDoctor'
                    ? `<button class="btn btn-sm btn-primary" data-action="call" data-id="${item.id}">Llamar paciente</button>`
                    : `<button class="btn btn-sm btn-outline-primary" data-action="consultation" data-id="${item.id}">Abrir consulta</button>`;
            } else if (role === 'patient') {
                buttons = `<button class="btn btn-sm btn-outline-primary" data-action="view" data-id="${item.id}">Ver cita</button>`;
            }
            return appointmentCard(item, buttons);
        }).join('');
    }

    async function loadDoctorAppointments(date) {
        const [waiting, inConsultation] = await Promise.all([
            request(`/doctor/queue?date=${encodeURIComponent(date)}`),
            request(`/appointments?date=${encodeURIComponent(date)}&status=EnConsulta`),
        ]);

        return { data: [...waiting.data, ...inConsultation.data] };
    }

    function renderTriage(item) {
        selectedAppointment = item;
        const triage = item.triage ?? {};
        detailPanel.classList.remove('d-none');
        emptyDetail.classList.add('d-none');
        detailContent.innerHTML = `<span class="medical-eyebrow">Registro de signos</span>
            <h2 class="h4 fw-bold">Paciente · ${escapeHtml(item.patient?.display_name ?? '')}</h2>
            <p class="text-secondary">Cita #${item.id} · ${escapeHtml(item.status)}</p>
            <form id="triage-form">
                <div class="vital-grid">
                    ${[
                        ['peso_kg', 'Peso (kg)', 'number', '0.1'],
                        ['altura_cm', 'Estatura (cm)', 'number', '0.1'],
                        ['temperatura_c', 'Temperatura (°C)', 'number', '0.1'],
                        ['frecuencia_cardiaca', 'Frecuencia cardíaca', 'number', '1'],
                        ['frecuencia_respiratoria', 'Frecuencia respiratoria', 'number', '1'],
                        ['dolor_escala', 'Dolor (0–10)', 'number', '1'],
                    ].map(([name, label, type, step]) => `<div><label class="form-label" for="v-${name}">${label}</label><input class="form-control" id="v-${name}" name="${name}" type="${type}" step="${step}" value="${escapeHtml(triage[name] ?? '')}"></div>`).join('')}
                </div>
                <label class="form-label mt-3" for="v-notas">Notas</label>
                <textarea class="form-control" id="v-notas" name="notas" rows="3">${escapeHtml(triage.notes ?? '')}</textarea>
                <div class="d-flex gap-2 mt-3">
                    <button type="submit" class="btn btn-outline-primary">Guardar signos</button>
                    <button type="button" class="btn btn-primary" data-action="complete-triage" data-id="${item.id}">Finalizar triaje</button>
                </div>
            </form>`;
    }

    async function renderConsultation(id) {
        const { data: item } = await request(`/appointments/${id}/clinical-summary`);
        selectedAppointment = item;
        detailPanel.classList.remove('d-none');
        emptyDetail.classList.add('d-none');
        const triage = item.triage ?? {};
        const consultation = item.consultation ?? {};
        detailContent.innerHTML = `<span class="medical-eyebrow">Atención médica</span>
            <h2 class="h4 fw-bold">${escapeHtml(item.patient?.display_name ?? 'Paciente')}</h2>
            <p class="text-secondary">${escapeHtml(item.specialty)} · ${escapeHtml(item.starts_at ? new Date(item.starts_at).toLocaleString() : '')}</p>
            <div class="alert alert-light border"><strong>Triaje</strong><br>
                Temp. ${escapeHtml(triage.temperature_c ?? '—')} °C · FC ${escapeHtml(triage.heart_rate ?? '—')}</div>
            <details class="mb-3"><summary class="text-primary">Modificar signos vitales</summary>
                <form id="doctor-triage-form" class="row g-2 mt-2">
                    ${[
                        ['temperatura_c', 'Temperatura °C', triage.temperature_c],
                        ['frecuencia_cardiaca', 'Frecuencia cardíaca', triage.heart_rate],
                        ['frecuencia_respiratoria', 'Frecuencia respiratoria', triage.respiratory_rate],
                    ].map(([name, label, value]) => `<div class="col-md-4"><label class="form-label">${label}</label><input name="${name}" class="form-control" type="number" step="0.1" value="${escapeHtml(value ?? '')}"></div>`).join('')}
                    <div class="col-12"><button class="btn btn-sm btn-outline-primary">Guardar signos modificados</button></div>
                </form>
            </details>
            <form id="consultation-form" class="row g-3">
                <div class="col-12"><label class="form-label" for="evaluation">Evaluación médica</label><textarea required id="evaluation" class="form-control" rows="4">${escapeHtml(consultation.evaluation)}</textarea></div>
                <div class="col-md-4"><label class="form-label" for="diagnosis-code">CIE-10</label><input id="diagnosis-code" class="form-control" maxlength="10" value="${escapeHtml(consultation.diagnosis_code)}"></div>
                <div class="col-md-8"><label class="form-label" for="diagnosis-text">Diagnóstico</label><input required id="diagnosis-text" class="form-control" value="${escapeHtml(consultation.diagnosis_text)}"></div>
                <div class="col-12"><label class="form-label" for="plan">Plan</label><textarea id="plan" class="form-control" rows="2">${escapeHtml(consultation.plan)}</textarea></div>
                <div class="col-12 d-flex gap-2 flex-wrap"><button type="submit" class="btn btn-outline-primary">Guardar consulta</button>
                <button type="button" class="btn btn-primary" data-action="complete-consultation" data-id="${id}">Finalizar consulta</button></div>
            </form>
            <hr><div class="d-flex gap-2 flex-wrap">
                <button class="btn btn-sm btn-outline-secondary" data-action="add-prescription" data-id="${id}">Agregar receta</button>
                <button class="btn btn-sm btn-outline-secondary" data-action="add-lab" data-id="${id}">Orden laboratorio</button>
                <button class="btn btn-sm btn-outline-secondary" data-action="add-imaging" data-id="${id}">Orden imágenes</button>
                <button class="btn btn-sm btn-outline-secondary" data-action="add-certificate" data-id="${id}">Certificado</button>
            </div>
            <div id="optional-form" class="mt-3"></div>`;
        selectedAppointment = item;
    }

    async function initializeBooking() {
        if (role !== 'patient' && role !== 'reception' && role !== 'admin') return;
        document.querySelector('#booking-panel').classList.remove('d-none');
        const { data } = await request('/specialties');
        document.querySelector('#specialty').innerHTML += data.map((specialty) => `<option value="${escapeHtml(specialty)}">${escapeHtml(specialty)}</option>`).join('');
    }

    document.querySelector('#specialty').addEventListener('change', async (event) => {
        const doctorSelect = document.querySelector('#doctor');
        doctorSelect.disabled = true;
        doctorSelect.innerHTML = '<option value="">Cargando…</option>';
        if (!event.target.value) return;
        try {
            const { data } = await request(`/doctors?specialty=${encodeURIComponent(event.target.value)}`);
            doctorSelect.innerHTML = '<option value="">Seleccione…</option>' + data.map((doctor) => `<option value="${doctor.id}">${escapeHtml(doctor.name)}</option>`).join('');
            doctorSelect.disabled = false;
        } catch (error) { notify(error.message, 'danger'); }
    });

    async function loadSlots() {
        const doctor = document.querySelector('#doctor').value;
        const specialty = document.querySelector('#specialty').value;
        const date = document.querySelector('#booking-date').value;
        const slots = document.querySelector('#slot');
        if (!doctor || !specialty || !date) return;
        slots.disabled = true;
        slots.innerHTML = '<option value="">Buscando horarios…</option>';
        try {
            const query = new URLSearchParams({ doctor_id: doctor, specialty, date });
            const { data } = await request(`/availability?${query}`);
            slots.innerHTML = '<option value="">Seleccione…</option>' + data.map((slot, index) => `<option value="${index}" data-schedule="${slot.schedule_id}" data-start="${escapeHtml(slot.starts_at)}">${new Date(slot.starts_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</option>`).join('');
            slots.disabled = false;
        } catch (error) { slots.innerHTML = '<option value="">No hay horarios disponibles</option>'; notify(error.message, 'danger'); }
    }
    document.querySelector('#doctor').addEventListener('change', loadSlots);
    document.querySelector('#booking-date').addEventListener('change', loadSlots);

    document.querySelector('#booking-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const slot = document.querySelector('#slot').selectedOptions[0];
        if (!slot?.dataset.start) return;
        const payload = {
            doctor_id: Number(document.querySelector('#doctor').value),
            schedule_id: Number(slot.dataset.schedule),
            starts_at: slot.dataset.start,
            reason: document.querySelector('#reason').value || null,
        };
        payload.patient = {
            document_type: document.querySelector('#document-type').value,
            document_number: document.querySelector('#document-number').value,
            first_name: document.querySelector('#first-name').value,
            last_name: document.querySelector('#last-name').value,
            birth_date: document.querySelector('#birth-date').value || null,
            phone: document.querySelector('#phone').value || null,
        };
        try {
            await request('/appointments', { method: 'POST', body: JSON.stringify(payload) });
            notify('La cita fue reservada.');
            event.target.reset();
            await loadAppointments();
            await loadSlots();
        } catch (error) { notify(error.message, 'danger'); }
    });

    list.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) return;
        const { action, id } = button.dataset;
        button.disabled = true;
        try {
            if (action === 'check-in') {
                await request(`/appointments/${id}/check-in`, { method: 'POST', body: '{}' });
                notify('Llegada registrada.');
            } else if (action === 'start-triage') {
                await request(`/appointments/${id}/triage/start`, { method: 'POST', body: '{}' });
                notify('Triaje iniciado.');
            } else if (action === 'triage') {
                const { data } = await request(`/appointments?date=${selectedDate.value}`);
                renderTriage(data.find((item) => String(item.id) === id));
            } else if (action === 'call') {
                await request(`/appointments/${id}/call`, { method: 'POST', body: JSON.stringify({}) });
                notify('Paciente llamado. La consulta está activa.');
                await renderConsultation(id);
            } else if (action === 'consultation') {
                await renderConsultation(id);
            } else if (action === 'view') {
                const { data } = await request(`/appointments?date=${selectedDate.value}`);
                const item = data.find((appointment) => String(appointment.id) === id);
                detailPanel.classList.remove('d-none');
                emptyDetail.classList.add('d-none');
                detailContent.innerHTML = `<h2 class="h4">Cita ${item.id}</h2><p>${escapeHtml(item.status)} · ${escapeHtml(item.specialty)}</p><p>${escapeHtml(item.starts_at ? new Date(item.starts_at).toLocaleString() : '')}</p>`;
            } else if (action === 'complete-triage') {
                await saveTriage(id, true);
            }
            await loadAppointments();
        } catch (error) { notify(error.message, 'danger'); }
        finally { button.disabled = false; }
    });

    async function saveTriage(id, complete = false) {
        const form = document.querySelector('#triage-form');
        const values = Object.fromEntries(new FormData(form));
        for (const key of Object.keys(values)) if (values[key] === '') values[key] = null;
        await request(`/appointments/${id}/triage`, { method: 'PUT', body: JSON.stringify(values) });
        if (complete) {
            await request(`/appointments/${id}/triage/complete`, { method: 'POST', body: '{}' });
            notify('Triaje finalizado y enviado a la cola médica.');
        } else notify('Signos vitales guardados.');
    }

    detailContent.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            if (event.target.id === 'triage-form') {
                await saveTriage(selectedAppointment?.id ?? event.target.querySelector('[data-action]')?.dataset.id);
            } else if (event.target.id === 'consultation-form') {
                const id = selectedAppointment.id;
                await request(`/appointments/${id}/consultation`, {
                    method: 'PUT',
                    body: JSON.stringify({
                        evaluacion: document.querySelector('#evaluation').value,
                        diagnostico_cie10: document.querySelector('#diagnosis-code').value || null,
                        diagnostico_texto: document.querySelector('#diagnosis-text').value,
                        plan: document.querySelector('#plan').value || null,
                    }),
                });
                notify('Evaluación y diagnóstico guardados.');
            } else if (event.target.id === 'doctor-triage-form') {
                const values = Object.fromEntries(new FormData(event.target));
                for (const key of Object.keys(values)) if (values[key] === '') values[key] = null;
                await request(`/appointments/${selectedAppointment.id}/triage`, {
                    method: 'PUT',
                    body: JSON.stringify(values),
                });
                notify('Signos vitales actualizados.');
            } else if (event.target.id === 'optional-clinical-form') {
                await saveOptionalForm(event.target);
            }
        } catch (error) { notify(error.message, 'danger'); }
    });

    async function saveOptionalForm(form) {
        const id = selectedAppointment.id;
        const type = form.dataset.type;
        const values = Object.fromEntries(new FormData(form));
        if (type === 'prescription') {
            await request(`/appointments/${id}/prescriptions`, { method: 'POST', body: JSON.stringify({ items: [{
                medicamento: values.medicamento, concentracion: values.concentracion || null,
                dosis: values.dosis, frecuencia: values.frecuencia, duracion: values.duracion,
            }] }) });
        } else if (type === 'order') {
            await request(`/appointments/${id}/orders`, { method: 'POST', body: JSON.stringify({
                tipo: values.tipo, indicacion_clinica: values.indicacion_clinica || null,
                items: [{ nombre: values.nombre, codigo: values.codigo || null }],
            }) });
        } else {
            await request(`/appointments/${id}/certificate`, { method: 'POST', body: JSON.stringify(values) });
        }
        document.querySelector('#optional-form').innerHTML = '';
        notify('Documento clínico emitido correctamente.');
    }

    detailContent.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) return;
        const { action, id } = button.dataset;
        if (action === 'complete-triage') {
            try { await saveTriage(id, true); await loadAppointments(); } catch (error) { notify(error.message, 'danger'); }
        } else if (action === 'complete-consultation') {
            try {
                await request(`/appointments/${id}/complete`, { method: 'POST', body: '{}' });
                notify('Consulta finalizada. El paciente salió de la cola activa.');
                detailPanel.classList.add('d-none');
                emptyDetail.classList.remove('d-none');
                await loadAppointments();
            } catch (error) { notify(error.message, 'danger'); }
        } else if (action.startsWith('add-')) {
            const optional = document.querySelector('#optional-form');
            const formType = action === 'add-prescription' ? 'prescription' : action === 'add-certificate' ? 'certificate' : 'order';
            optional.innerHTML = `<form id="optional-clinical-form" data-type="${formType}" class="row g-2 border rounded p-3">
                <h3 class="h6 fw-bold">${formType === 'prescription' ? 'Receta médica' : formType === 'certificate' ? 'Certificado médico' : 'Orden complementaria'}</h3>
                ${formType === 'prescription' ? `<div class="col-md-6"><label class="form-label">Medicamento</label><input name="medicamento" class="form-control" required></div><div class="col-md-6"><label class="form-label">Concentración</label><input name="concentracion" class="form-control"></div><div class="col-md-4"><label class="form-label">Dosis</label><input name="dosis" class="form-control" required></div><div class="col-md-4"><label class="form-label">Frecuencia</label><input name="frecuencia" class="form-control" required></div><div class="col-md-4"><label class="form-label">Duración</label><input name="duracion" class="form-control" required></div>` :
                    formType === 'certificate' ? `<div class="col-md-4"><label class="form-label">Tipo</label><input name="tipo" class="form-control" value="Reposo" required></div><div class="col-md-4"><label class="form-label">Desde</label><input name="desde" type="date" class="form-control" required></div><div class="col-md-4"><label class="form-label">Hasta</label><input name="hasta" type="date" class="form-control"></div><div class="col-12"><label class="form-label">Observaciones</label><textarea name="observaciones" class="form-control"></textarea></div>` :
                        `<div class="col-md-4"><label class="form-label">Tipo</label><select name="tipo" class="form-select"><option>Laboratorio</option><option>Imagen</option></select></div><div class="col-md-8"><label class="form-label">Estudio solicitado</label><input name="nombre" class="form-control" required></div><div class="col-12"><label class="form-label">Indicación clínica</label><textarea name="indicacion_clinica" class="form-control"></textarea></div>`}
                <div class="col-12"><button class="btn btn-sm btn-primary" type="submit">Emitir</button></div>
            </form>`;
        }
    });

    const localToday = new Date();
    selectedDate.value = new Date(localToday.getTime() - localToday.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    selectedDate.addEventListener('change', () => loadAppointments().catch((error) => notify(error.message, 'danger')));
    document.querySelector('#refresh-queue').addEventListener('click', () => loadAppointments().catch((error) => notify(error.message, 'danger')));
    initializeBooking().catch((error) => notify(error.message, 'danger'));
    loadAppointments().catch((error) => notify(error.message, 'danger'));

    if (role === 'doctor' || role === 'nurse' || role === 'reception') {
        window.setInterval(() => {
            loadAppointments().then(() => {
                document.querySelector('#connection-state').textContent = `Actualizado ${new Date().toLocaleTimeString()}`;
            }).catch(() => {
                document.querySelector('#connection-state').textContent = 'Sin conexión';
                document.querySelector('#connection-state').className = 'badge text-bg-warning';
            });
        }, 15000);
    }
}
