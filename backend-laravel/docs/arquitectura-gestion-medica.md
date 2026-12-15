# Arquitectura del sistema de gestión médica

## 1. Alcance y decisiones

Este documento propone un módulo de gestión de consultas para incorporar a la aplicación Laravel existente. La aplicación usa Laravel 12, PHP 8.2+, Blade, Vite y Bootstrap; por ello se recomienda comenzar como un **monolito modular Laravel**, sin introducir microservicios ni un framework frontend adicional.

- **Backend:** Laravel (controladores API delgados, Form Requests, Policies y servicios de aplicación).
- **Datos:** base relacional. PostgreSQL es la opción recomendada en producción por su soporte de concurrencia y restricciones; las migraciones deben mantenerse compatibles con el entorno SQLite de desarrollo cuando sea posible.
- **UI inicial:** Blade y Bootstrap 5; JavaScript modular para interacción y Laravel Echo para eventos en vivo. La misma API permitirá migrar posteriormente la UI a una SPA o app móvil.
- **Tiempo real:** Laravel Broadcasting con Laravel Reverb en producción. Polling cada 15–30 segundos sirve como respaldo si el socket se desconecta.
- **Zona horaria:** guardar timestamps en UTC y mostrar horarios en la zona configurada para la sede clínica.
- **Seguridad:** autenticación existente, autorización por rol/sede y registro de auditoría para cambios en datos clínicos.

El diseño distingue paciente, profesional y cita: `users` conserva las cuentas y autenticación existentes; `pacientes` agrega la identidad clínica. El profesional se representa como un usuario autorizado con rol de médico y sus datos se referencian por `medico_id`.

## 2. Flujo funcional

```mermaid
stateDiagram-v2
    [*] --> Pendiente: reserva / recepción registra llegada
    Pendiente --> EnTriaje: enfermería inicia admisión
    EnTriaje --> EsperandoDoctor: signos vitales guardados
    EsperandoDoctor --> EnConsulta: médico llama al paciente
    EnConsulta --> Finalizada: consulta cerrada
    Pendiente --> Cancelada: cancelación autorizada
    Pendiente --> NoAsistio: cierre administrativo
    EnTriaje --> Cancelada: cancelación autorizada
    EsperandoDoctor --> Cancelada: cancelación autorizada
```

1. El paciente consulta disponibilidad y reserva un horario. La cita queda `Pendiente`.
2. Recepción confirma la llegada, registrando `check_in_at`; el estado puede permanecer `Pendiente` hasta iniciar el triaje.
3. Enfermería inicia el triaje (`EnTriaje`), registra signos vitales y lo finaliza. Al guardar, la cita pasa a `EsperandoDoctor`.
4. El dashboard del médico muestra su cola de espera; al llamar al siguiente paciente, la cita pasa a `EnConsulta`.
5. El médico registra evaluación y diagnóstico, agrega recetas, órdenes o certificado si corresponde, y finaliza la consulta. La cita queda `Finalizada` y desaparece de la cola activa. El dashboard vuelve a mostrar los demás pacientes en espera.

Las transiciones se validan en el servidor, no solo en la interfaz. Una transición inválida responde `409 Conflict`. Los estados operativos adicionales `Cancelada` y `NoAsistio` evitan usar `Finalizada` para representar inasistencias o cancelaciones.

## 3. Modelo relacional

Los tipos son conceptuales/portables (`BIGINT`, `VARCHAR`, `TEXT`, `DATE`, `TIME`, `TIMESTAMP`, `DECIMAL`, `BOOLEAN`). Aplicar timestamps con zona UTC y convenciones Laravel (`id`, `created_at`, `updated_at`). Las FK a `users` apuntan a la tabla existente. Los datos identificatorios y clínicos no deben exponerse en logs.

### Entidades solicitadas

| Tabla | Campos principales |
|---|---|
| **pacientes** | `id BIGINT PK`; `user_id BIGINT NULL FK users.id UNIQUE`; `tipo_documento VARCHAR(20)`; `numero_documento VARCHAR(40) UNIQUE`; `nombres VARCHAR(120)`; `apellidos VARCHAR(120)`; `fecha_nacimiento DATE`; `sexo VARCHAR(30) NULL`; `telefono VARCHAR(30) NULL`; `email VARCHAR(254) NULL`; `direccion TEXT NULL`; `contacto_emergencia VARCHAR(160) NULL`; `alergias TEXT NULL`; `antecedentes_relevantes TEXT NULL`; timestamps; `deleted_at TIMESTAMP NULL`. |
| **horarios_medicos** | `id BIGINT PK`; `medico_id BIGINT FK users.id`; `especialidad VARCHAR(120)` (o FK a catálogo de especialidades); `dia_semana SMALLINT`; `hora_inicio TIME`; `hora_fin TIME`; `duracion_minutos SMALLINT`; `vigente_desde DATE`; `vigente_hasta DATE NULL`; `sede VARCHAR(120) NULL`; `activo BOOLEAN`; timestamps. Índice `(medico_id, dia_semana, vigente_desde, activo)`. |
| **citas** | `id BIGINT PK`; `paciente_id BIGINT FK pacientes.id`; `medico_id BIGINT FK users.id`; `horario_medico_id BIGINT NULL FK horarios_medicos.id`; `especialidad VARCHAR(120)`; `inicio_at TIMESTAMP`; `fin_at TIMESTAMP`; `estado VARCHAR(24)` (`Pendiente`, `EnTriaje`, `EsperandoDoctor`, `EnConsulta`, `Finalizada`, `Cancelada`, `NoAsistio`); `check_in_at TIMESTAMP NULL`; `motivo_consulta TEXT NULL`; `creada_por BIGINT NULL FK users.id`; `version INTEGER NOT NULL DEFAULT 0`; timestamps. Índices `(medico_id, estado, inicio_at)` y `(paciente_id, inicio_at)`. |
| **triajes** | `id BIGINT PK`; `cita_id BIGINT FK citas.id UNIQUE`; `enfermero_id BIGINT FK users.id`; `peso_kg DECIMAL(5,2) NULL`; `altura_cm DECIMAL(5,2) NULL`; `temperatura_c DECIMAL(4,1) NULL`; `presion_sistolica SMALLINT NULL`; `presion_diastolica SMALLINT NULL`; `frecuencia_cardiaca SMALLINT NULL`; `frecuencia_respiratoria SMALLINT NULL`; `saturacion_oxigeno DECIMAL(4,1) NULL`; `dolor_escala SMALLINT NULL`; `notas TEXT NULL`; `iniciado_at TIMESTAMP`; `finalizado_at TIMESTAMP NULL`; timestamps. Validar unidades y rangos de acuerdo con la política clínica. |
| **consultas** | `id BIGINT PK`; `cita_id BIGINT FK citas.id UNIQUE`; `medico_id BIGINT FK users.id`; `triaje_id BIGINT NULL FK triajes.id`; `motivo TEXT NULL`; `historia_enfermedad TEXT NULL`; `evaluacion TEXT`; `diagnostico_cie10 VARCHAR(10) NULL`; `diagnostico_texto TEXT`; `plan TEXT NULL`; `seguimiento TEXT NULL`; `iniciada_at TIMESTAMP`; `finalizada_at TIMESTAMP NULL`; timestamps. Índices por `medico_id` y fecha. |
| **recetas** | `id BIGINT PK`; `consulta_id BIGINT FK consultas.id`; `prescriptor_id BIGINT FK users.id`; `estado VARCHAR(20)` (`Emitida`, `Anulada`); `indicaciones TEXT NULL`; `emitida_at TIMESTAMP`; timestamps. Una consulta puede tener cero o varias recetas. |
| **ordenes_laboratorio** | `id BIGINT PK`; `consulta_id BIGINT FK consultas.id`; `medico_id BIGINT FK users.id`; `tipo VARCHAR(20)` (`Laboratorio`, `Imagen`); `estado VARCHAR(20)` (`Emitida`, `Cancelada`); `indicacion_clinica TEXT NULL`; `emitida_at TIMESTAMP`; timestamps. Una consulta puede tener cero o varias órdenes; sus prestaciones se desglosan en `orden_items` (ver extras). |
| **certificados_medicos** | `id BIGINT PK`; `consulta_id BIGINT FK consultas.id UNIQUE`; `medico_id BIGINT FK users.id`; `tipo VARCHAR(40)`; `desde DATE`; `hasta DATE NULL`; `observaciones TEXT NULL`; `numero VARCHAR(40) UNIQUE`; `emitido_at TIMESTAMP`; timestamps. Cero o un certificado por consulta en esta versión; retirar `UNIQUE` si la regla de negocio permite varios. |

### Tablas de detalle y soporte necesarias

El conjunto solicitado necesita algunas tablas de soporte para representar datos normalizados y conservar el historial:

| Tabla | Campos principales y propósito |
|---|---|
| **receta_items** | `id PK`; `receta_id FK recetas.id`; `medicamento VARCHAR(180)`; `concentracion VARCHAR(100) NULL`; `forma_farmaceutica VARCHAR(80) NULL`; `dosis VARCHAR(120)`; `via VARCHAR(50) NULL`; `frecuencia VARCHAR(120)`; `duracion VARCHAR(100)`; `cantidad VARCHAR(80) NULL`; `instrucciones TEXT NULL`. Una fila por medicamento. |
| **orden_items** | `id PK`; `orden_id FK ordenes_laboratorio.id`; `codigo VARCHAR(50) NULL`; `nombre VARCHAR(180)`; `indicaciones TEXT NULL`. Una fila por análisis o estudio de imagen. |
| **historial_estados_cita** | `id PK`; `cita_id FK citas.id`; `estado_anterior VARCHAR(24) NULL`; `estado_nuevo VARCHAR(24)`; `actor_id BIGINT NULL FK users.id`; `ocurrido_at TIMESTAMP`; `nota TEXT NULL`. Trazabilidad de transiciones. |
| **especialidades** (opcional) | `id PK`; `nombre VARCHAR(120) UNIQUE`; `activa BOOLEAN`. Sustituye texto repetido si las especialidades se administran como catálogo. |

### Relaciones y restricciones

- `pacientes 1 — N citas`; `users (médico) 1 — N citas`; `horarios_medicos 1 — N citas`.
- `citas 1 — 0..1 triajes`; `citas 1 — 0..1 consultas`; `triajes 1 — N consultas` técnicamente posible, aunque la aplicación debe asociar a la cita su único triaje.
- `consultas 1 — N recetas`; `recetas 1 — N receta_items`; `consultas 1 — N ordenes_laboratorio`; `ordenes_laboratorio 1 — N orden_items`; `consultas 1 — 0..1 certificados_medicos`.
- `citas 1 — N historial_estados_cita`.
- No borrar en cascada historia clínica ni consultas: usar `RESTRICT`/baja lógica; restringir borrado de pacientes con citas y conservar registros sujetos a retención legal.
- Impedir doble reserva del mismo médico/intervalo en una transacción. La validación debe considerar solapamiento (`inicio_existente < fin_nuevo AND fin_existente > inicio_nuevo`) y no solo igualdad de hora. Para alta concurrencia, bloquear el horario/agenda con `SELECT ... FOR UPDATE` o una estrategia equivalente.
- Validar `fin_at > inicio_at`, inicio/fin del bloque, y que las medidas fisiológicas sean numéricas y estén en rangos admitidos. Reglas de valores límite deben configurarse con responsables clínicos.
- Índices para consultas por cola: `(medico_id, estado, inicio_at)`; para agendas: `(medico_id, inicio_at, fin_at)`; para búsquedas del paciente: `numero_documento`.

## 4. API REST

Prefijo `/api/v1/medical`; respuestas JSON; autenticación mediante sesión web segura para el portal. Form Requests/validación de Laravel autorizan por rol y relación clínica. Las fechas se envían ISO 8601 con offset (`2026-10-05T09:30:00-04:00`). Errores estándar: `401` no autenticado, `403` no autorizado, `404` no existe/no visible, `409` conflicto de estado u horario, `422` validación. El soporte de token para cliente móvil requiere integrar Sanctum.

### Paciente, agenda y admisión

| Método y ruta | Uso / payload principal |
|---|---|
| `GET /specialties` | Especialidades disponibles. |
| `GET /doctors?specialty_id=&date=` | Médicos filtrados para reserva. |
| `GET /availability?doctor_id=&date=` | Intervalos disponibles según horarios y citas activas. |
| `POST /appointments` | Reserva. `{ "doctor_id": 42, "schedule_id": 7, "starts_at": "2026-10-05T09:30:00-04:00", "reason": "Control", "patient": { "document_type": "CI", "document_number": "123456", "first_name": "Ana", "last_name": "Pérez", "birth_date": "1990-05-03", "phone": "..." } }`. Paciente toma su `user_id` de la sesión; recepción/admin puede registrar el perfil por documento. |
| `GET /appointments?from=&to=&status=` | Citas visibles al usuario según rol y permisos. |
| `GET /appointments/{id}` | Detalle autorizado de una cita. |
| `POST /appointments/{id}/check-in` | Recepción registra llegada: `{ "arrived_at": "2026-10-05T09:18:00-04:00" }`. El servidor establece `check_in_at` si no se envía. |
| `POST /appointments/{id}/cancel` | Cancela si la política y el estado permiten hacerlo: `{ "reason": "..." }`. |

### Triaje, dashboard y consulta médica

| Método y ruta | Uso / payload principal |
|---|---|
| `POST /appointments/{id}/triage/start` | Enfermería inicia el triaje y cambia `Pendiente → EnTriaje`. |
| `PUT /appointments/{id}/triage` | Crea/actualiza signos vitales: `{ "weight_kg": 68.4, "height_cm": 171, "temperature_c": 36.7, "blood_pressure": { "systolic": 118, "diastolic": 76 }, "heart_rate": 72, "respiratory_rate": 16, "oxygen_saturation": 98, "pain_scale": 1, "notes": "" }`. |
| `POST /appointments/{id}/triage/complete` | Enfermería finaliza y cambia `EnTriaje → EsperandoDoctor`. |
| `GET /doctor/queue?date=&status=EsperandoDoctor` | Pacientes en espera del médico autenticado, ordenados por prioridad definida y hora de llegada. Respuesta paginada, datos mínimos necesarios. |
| `POST /appointments/{id}/call` | El médico llama al paciente y cambia `EsperandoDoctor → EnConsulta`. |
| `GET /appointments/{id}/clinical-summary` | Resumen autorizado: datos pertinentes del paciente, signos vitales e historial permitido. No exponer por defecto antecedentes no necesarios. |
| `PUT /appointments/{id}/consultation` | Guarda borrador/evaluación: `{ "reason": "...", "history": "...", "evaluation": "...", "diagnosis": { "cie10": "J06.9", "text": "..." }, "plan": "...", "follow_up": "..." }`. |
| `POST /appointments/{id}/prescriptions` | Emite receta. `{ "items": [{ "medicine": "Medicamento", "strength": "500 mg", "form": "tableta", "dose": "1 tableta", "route": "oral", "frequency": "cada 8 horas", "duration": "5 días", "quantity": "15", "instructions": "..." }], "instructions": "..." }`. |
| `POST /appointments/{id}/orders` | Emite orden de laboratorio o imágenes. `{ "tipo": "Laboratorio", "indicacion_clinica": "...", "items": [{ "codigo": "HEM", "nombre": "Hemograma", "indicaciones": "..." }] }`; `tipo` admite `Laboratorio` o `Imagen`. |
| `POST /appointments/{id}/certificate` | Emite certificado si aplica. `{ "type": "Reposo", "from": "2026-10-05", "to": "2026-10-06", "observations": "..." }`. Validar elegibilidad y autorización del médico; registrar número único. |
| `POST /appointments/{id}/complete` | Cierra consulta y cita de forma atómica. `{ "consultation_id": 93 }`. Responde con cita `Finalizada` y recursos emitidos. |

Las rutas de crear receta/órdenes/certificado deben validar que la cita está `EnConsulta`, pertenece al médico autenticado y no está cerrada. Los recursos de impresión/descarga, si se agregan (`GET /prescriptions/{id}/pdf`, etc.), deben autorizarse y auditarse como datos clínicos.

### Ejemplo de respuesta de una cita

```json
{
  "data": {
    "id": 1204,
    "status": "EsperandoDoctor",
    "starts_at": "2026-10-05T09:30:00-04:00",
    "checked_in_at": "2026-10-05T09:18:00-04:00",
    "patient": { "id": 301, "display_name": "Paciente" },
    "triage": {
      "temperature_c": 36.7,
      "blood_pressure": { "systolic": 118, "diastolic": 76 },
      "heart_rate": 72,
      "oxygen_saturation": 98
    },
    "version": 3
  }
}
```

Minimizar campos sensibles en listados; `display_name` no necesita nombre completo si el personal puede identificar al paciente por el mecanismo definido por la clínica.

## 5. Tiempo real

Usar canales privados autenticados; el backend autoriza al usuario según rol, sede y médico asignado. No usar canales públicos ni enviar diagnóstico, receta, signos vitales, documento o nombre completo en eventos. El evento notifica que hay cambios y el cliente vuelve a consultar la API autorizada.

| Evento | Canal | Datos mínimos |
|---|---|---|
| `AppointmentStatusChanged` | `private-clinic.{clinicId}.queue` | `{ appointment_id, previous_status, status, version, occurred_at }` |
| `TriageCompleted` | `private-doctor.{doctorId}.queue` y canal de clínica correspondiente | `{ appointment_id, version, occurred_at }` |
| `PatientCalled` | Canal autorizado de clínica/sala | `{ appointment_id, room, occurred_at }` |
| `QueueUpdated` | Canal privado del médico | `{ doctor_id, date, waiting_count, version }` |

Publicar eventos **después del commit** para evitar notificar datos que hayan revertido. El cliente suscrito invalida/refresca la cola; reconecta y vuelve a pedir snapshot REST, pues los eventos no reemplazan el estado persistido. En desconexión, usar polling de respaldo; pausar el polling mientras el socket esté conectado salvo un refresh de reconciliación periódico.

## 6. Frontend y experiencia de usuario

### Organización de vistas y componentes

```text
resources/views/medical/
  appointments/index.blade.php
  appointments/book.blade.php
  reception/check-in.blade.php
  nursing/triage.blade.php
  doctor/dashboard.blade.php
  doctor/consultation.blade.php
resources/js/medical/
  appointment-booking.js
  reception-checkin.js
  triage-form.js
  doctor-queue.js
  consultation-form.js
```

Componentes Blade compartidos recomendados: `patient-search`, `appointment-card`, `status-badge`, `vital-signs-form`, `diagnosis-field`, `prescription-editor`, `lab-order-editor`, `certificate-form` y `confirmation-modal`. Extraer formularios compartidos únicamente cuando exista UI duplicada; conservar las vistas actuales fuera del módulo médico.

### Vistas por rol

- **Paciente / reserva:** pasos de especialidad → médico → fecha/hora → confirmación; calendario con disponibilidad, resumen, mensajes de validación y citas propias.
- **Recepción:** búsqueda de paciente con coincidencias seguras, agenda del día y acción de check-in; mostrar identificadores mínimos y confirmación antes de cambiar estado.
- **Enfermería:** lista de llegadas, ficha del paciente y formulario de constantes con unidades junto al campo, validación de rangos, guardado de borrador y acción explícita “Finalizar triaje”.
- **Médico:** dashboard con contadores, lista “Esperando doctor”, hora de llegada/espera, actualización en vivo y estado de conexión; botón “Llamar” con confirmación si ya hay consulta activa.
- **Consulta:** panel de contexto clínico y signos vitales; secciones de motivo, evaluación, CIE-10/texto y plan; subformularios opcionales para receta, laboratorio/imágenes y certificado. Guardar borrador separado de finalizar. Confirmación de cierre y feedback claro.

### Estado cliente

La fuente de verdad es la API. Mantener en el cliente solamente filtros, formulario/borrador y caché de la cola; tras una mutación correcta o evento socket, recargar el registro autoritativo. No avanzar la cita de estado de forma optimista si la acción puede competir con otra estación.

- Mostrar indicador de conexión, última sincronización y fallback de polling.
- Deshabilitar acciones durante el envío y enviar `version`/`If-Match` al editar para detectar actualizaciones concurrentes (`409`).
- En errores `422`, asociar mensajes a campos; en errores `409`, refrescar y explicar el estado actual.
- No almacenar datos clínicos en `localStorage`, analítica, consola ni notificaciones del navegador. Limpiar formularios al cerrar sesión.
- Compatibilidad con teclado, foco visible, etiquetas y unidades accesibles; interfaz adaptable para recepción/tablet y consultorio.

## 7. Organización del backend Laravel

```text
app/
  Models/Medical/{Patient,Appointment,DoctorSchedule,Triage,Consultation,Prescription,PrescriptionItem,LabOrder,LabOrderItem,MedicalCertificate}.php
  Http/Controllers/Api/V1/Medical/
  Http/Requests/Medical/
  Policies/{AppointmentPolicy,ClinicalRecordPolicy}.php
  Actions/Medical/{BookAppointment,CheckInPatient,CompleteTriage,CallPatient,CompleteConsultation}.php
  Events/Medical/
database/migrations/
routes/api.php
resources/views/medical/
resources/js/medical/
```

Cada Action encapsula una transición de negocio. Dentro de una transacción, bloquear la cita (`lockForUpdate`), verificar estado/versión y autorización, persistir cambios e historial, y publicar evento tras confirmar. Usar `DB::transaction()` con reintentos limitados en conflictos transitorios. No aceptar `patient_id`, `doctor_id`, estado, prescriptor ni autor desde formularios cuando pueden derivarse de la sesión/rol.

## 8. Controles clínicos y de operación

- Roles mínimos: paciente, recepción, enfermería, médico y administrador. Aplicar mínimo privilegio en endpoints, vistas, canales y exportación.
- HTTPS obligatorio; contraseñas y cookies seguras; CSRF en sesión web; límites de frecuencia en búsqueda y reservas; expiración de sesión adecuada a equipos compartidos.
- Auditar accesos y cambios clínicos (usuario, recurso, acción, fecha, motivo cuando aplique); proteger el log contra edición no autorizada. La auditoría no debe copiar innecesariamente el texto clínico.
- Cifrar respaldos y almacenamiento; restringir entornos y accesos; definir retención, consentimiento, exportación y rectificación conforme a normativa local antes de producción.
- Separar por clínica/sede en autorización y, si hay multitenencia, usar `clinic_id` como FK/alcance obligatorio en todas las entidades pertinentes desde la primera migración.
- No presentar valores de triaje como diagnóstico ni calcular alertas clínicas sin criterios aprobados por el responsable médico.
- Recetas, certificados y órdenes son documentos firmados/emitidos por profesionales autorizados; registrar prescriptor, fecha y estado, y conservar historial de anulación.

## 9. Plan de implementación incremental

1. **Fundación:** definir roles, sedes, especialidades, políticas de privacidad y estados; agregar migraciones/modelos y pruebas de integridad.
2. **Agenda/admisión:** disponibilidad sin solapamiento, reserva transaccional, check-in, cancelación e historial de estados.
3. **Triaje y cola:** formularios y Actions, endpoints, dashboard, broadcasting y fallback de polling.
4. **Consulta:** evaluación, CIE-10/texto y cierre atómico; permisos, borradores y auditoría.
5. **Módulos condicionales:** receta/ítems, órdenes con catálogo de pruebas y certificado; generación de PDF solo tras validar autorización.
6. **Endurecimiento:** pruebas de concurrencia, autorización cruzada entre pacientes/médicos, accesibilidad, retención de información, monitoreo y restauración de respaldos.

Pruebas mínimas: transiciones válidas e inválidas; doble reserva concurrente; paciente no puede ver citas ajenas; médico no puede modificar consulta de otro médico; triaje requerido antes de la cola; recetas y certificado solo durante una consulta activa; cierre repetido idempotente; evento emitido solo después del commit; reconciliación de cola al reconectar.

## 10. Implementación inicial en este proyecto

Se agregó el módulo ejecutable en Laravel:

- Migración `2026_10_05_000001_create_medical_workflow_tables` para las tablas clínicas y el rol del usuario (por defecto `patient`).
- API autenticada de sesión en `/api/v1/medical`, con autorización por roles `patient`, `reception`, `nurse`, `doctor` y `admin`. La interfaz web consume esta API con protección CSRF.
- Panel en `/dashboard/medical` y actualización de colas mediante polling cada 15 segundos. Este primer corte no requiere un servidor WebSocket; los endpoints y la UI se pueden migrar a Broadcasting/Reverb después.
- El módulo implementa reserva con bloqueo transaccional por médico, check-in, triaje, cola, llamado, evaluación CIE-10/texto, receta, órdenes, certificado y cierre.
- Pruebas feature para reserva duplicada, flujo integral y autorización de consulta por médico.

Para habilitar personal clínico, un administrador de infraestructura debe asignar roles existentes de forma explícita (no se aceptan desde el formulario de registro):

```php
$user = App\Models\User::where('email', 'medico@clinica.example')->firstOrFail();
$user->forceFill(['role' => 'doctor'])->save();
```

Repetir con `nurse`, `reception` o `admin` según el privilegio requerido. Los horarios se registran por el endpoint protegido `POST /api/v1/medical/schedules` con usuario `admin`. Ejecutar `php artisan migrate` y compilar assets (`npm run build`) al desplegar. Para integrar una aplicación móvil con tokens, agregar Laravel Sanctum y una política de gestión/revocación de tokens; este corte protege las rutas mediante la sesión web autenticada y no habilita bearer tokens.

## 11. Acceso e interfaz independiente del especialista

- El login paciente conserva `/login` y presenta el botón **Iniciar sesión especialista**, que abre `/especialista/login`. Ambos flujos autentican la tabla `users`; la pantalla profesional solo acepta usuarios cuyo rol sea `doctor`, aplica límite de intentos y redirige al portal exclusivo `/especialista`.
- Las cuentas con rol `doctor` son rechazadas por el login paciente. Las rutas del portal validan ese rol; el resto de la aplicación de paciente está limitado al rol `patient`.
- El portal del especialista ofrece dashboard estadístico y cola, llamada directa, módulo de consulta con signos corregibles y diagnósticos principal/secundario, historia clínica/timeline y adjuntos privados, calendario día/semana/mes, gestión de horarios y ausencias, reportes con descarga PDF y perfil con matrícula, especialidad y sello gráfico.
- La disponibilidad de vacaciones/días libres se persiste en `doctor_absences` y excluye automáticamente esas fechas de la reserva pública. El calendario muestra las citas dentro del rango elegido y permite desactivar bloques de horario sin borrar el historial.
- Los adjuntos clínicos se guardan en almacenamiento privado (`storage/app`), con descarga autorizada por una ruta autenticada; PDF y formatos de imagen permitidos, máximo 10 MB. No son accesibles mediante un enlace público directo.
- El sello cargado es una imagen gráfica, no una firma criptográfica ni una firma digital cualificada. Verificar regulación local y firma electrónica legal antes de usar los PDFs como documentos legalmente firmados.
- Asignar un rol requiere acceso administrativo a la consola/BD. Ejemplo: `php artisan tinker --execute='$user = App\Models\User::where("email", "doctor@clinica.test")->firstOrFail(); $user->forceFill(["role" => "doctor"])->save();'`. Después el profesional inicia sesión en `/especialista/login` con su correo/contraseña existente.
