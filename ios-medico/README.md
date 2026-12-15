# Melascan Médico iOS (Portal del Especialista en Xcode)

Aplicación nativa iOS desarrollada en **SwiftUI** (iOS 17.0+) que replica el **100% de las funcionalidades del Portal del Especialista (`specialist/index.blade.php` y `specialist-portal.js`)** de tu proyecto **Melascan**.

---

## 🩺 Módulos Incluidos

1. **Acceso y Registro de Especialista (`SpecialistAuthView.swift`):**
   - Inicio de sesión para médicos aprobados (`role = doctor`, `status = approved`).
   - Registro de nuevos especialistas con Nombre completo, Correo profesional, Matrícula profesional, Especialidad, Teléfono, Código de invitación y Contraseña (mínimo 8 caracteres), quedando sujetos a aprobación administrativa (`status = pending`).
   - Accesos rápidos preconfigurados con los médicos reales de `database.sqlite` (**Dr. Milton lima** y **Dr. Pedro Bustamante**).

2. **Dashboard Principal y Cola de Atención (`DoctorDashboardView.swift`):**
   - 4 Indicadores de jornada: *Pacientes atendidos*, *En espera*, *Pendientes de llamada* y *Siguiente en cola*.
   - Cola de atención en vivo con estados (*Pendiente, En triaje, En espera, En consulta, Atendido, Cancelada*).
   - Botón **"Llamar siguiente paciente"**, **"Llamar"**, **"Abrir ficha"** e **"Historia"**.

3. **Consulta Médica Activa (`ActiveConsultationView.swift`):**
   - **Signos vitales de triaje (editables):** Temperatura °C, Pulso/min, Respiraciones/min, Peso kg, Talla cm, Dolor 0–10.
   - **Anamnesis y Diagnóstico:** Motivo de consulta, Evolución y síntomas, Evaluación médica, catálogo oficial de sugerencias **CIE-10 Dermatológicas** (*C43.9 Melanoma, C44.91 Carcinoma basocelular, L57.0 Queratosis actínica, D22.9 Nevus melanocítico, etc.*), Diagnóstico principal y secundario, y Plan de tratamiento.
   - **Rutina y próxima cita de control:** Producto indicado, instrucciones, fechas de inicio/control y recordatorios AM / PM.
   - **Emisión de Documentos Clínicos:**
     - **+ Receta médica** (Fármaco, concentración, dosis, vía, frecuencia, duración).
     - **+ Orden de Laboratorio / Imágenes** (Tipo, estudio, indicación clínica).
     - **+ Certificado médico / reposo** (Tipo, fecha inicio, días autorizados, observaciones).
   - **Guardar evaluación** y **Guardar y finalizar consulta**.

4. **Historia Clínica del Paciente (`PatientClinicalHistoryView.swift`):**
   - Buscador por documento, nombre o número de expediente.
   - Ficha clínica con alergias y antecedentes.
   - **Evaluaciones MELASCAN del paciente:** Nivel de riesgo, puntaje / 5, las 7 respuestas ABCDE y clínicas, galería de seguimiento fotográfico y modal **"Comparar con foto inicial"** lado a lado.
   - Subida y listado de resultados/archivos adjuntos (*Laboratorio, Imagen, Otro*).
   - **Línea de tiempo clínica** con todas las consultas, recetas, órdenes y certificados previos.

5. **Agenda, Horarios y Reportes (`ScheduleAndReportsView.swift`):**
   - Configuración de disponibilidad por días de la semana (Lunes a Domingo), horario inicio/fin, duración por cita, sede y vigencia.
   - Calendario de citas (*Día, Semana, Mes, Toda la vigencia*).
   - Registro de vacaciones / días no laborables.
   - Reportes e historial de atenciones filtrables por rango de fechas.

6. **Mi Perfil Profesional (`DoctorProfileView.swift`):**
   - Nombre profesional, especialidad, matrícula/colegiatura, teléfono, ciudad, modalidad (*Presencial, Virtual, Ambas*), dirección, coordenadas GPS (*Usar GPS*) y vista previa de firma/sello gráfico.
