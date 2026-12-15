<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Evaluacion;
use App\Models\Medical\Appointment;
use App\Models\Medical\AppointmentStateHistory;
use App\Models\Medical\Consultation;
use App\Models\Medical\DoctorSchedule;
use App\Models\Medical\LabOrder;
use App\Models\Medical\MedicalCertificate;
use App\Models\Medical\Patient;
use App\Models\Medical\PatientEvolutionPhoto;
use App\Models\Medical\Prescription;
use App\Models\Medical\Triage;
use App\Models\Medical\TreatmentCheckin;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MedicalWorkflowController extends Controller
{
    private const ACTIVE_APPOINTMENT_STATES = ['Pendiente', 'EnTriaje', 'EsperandoDoctor', 'EnConsulta'];

    public function specialties(): JsonResponse
    {
        return response()->json([
            'data' => DoctorSchedule::query()->where('activo', true)->distinct()->orderBy('especialidad')
                ->pluck('especialidad')->values(),
        ]);
    }

    public function doctors(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'specialty' => ['required', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'modality' => ['nullable', 'in:presencial,virtual'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
        ]);

        $ids = DoctorSchedule::query()->where('activo', true)
            ->where('especialidad', $request->input('specialty'))
            ->distinct()->pluck('medico_id');

        $doctors = User::query()->whereIn('id', $ids)->where('role', 'doctor')
            ->when($filters['city'] ?? null, fn (Builder $query, string $city) => $query
                ->where('clinic_city', 'like', '%'.$city.'%'))
            ->when($filters['modality'] ?? null, fn (Builder $query, string $modality) => $query
                ->whereIn('consultation_mode', [$modality, 'ambas']))
            ->orderBy('name')->get([
                'id', 'name', 'professional_specialty', 'medical_license_number',
                'professional_phone', 'clinic_address', 'clinic_city',
                'clinic_latitude', 'clinic_longitude', 'consultation_mode',
            ]);

        $data = $doctors->map(function (User $doctor) use ($filters) {
            $distance = null;
            if (isset($filters['lat'], $filters['lng'], $doctor->clinic_latitude, $doctor->clinic_longitude)) {
                $distance = round($this->distanceInKilometers(
                    (float) $filters['lat'],
                    (float) $filters['lng'],
                    $doctor->clinic_latitude,
                    $doctor->clinic_longitude
                ), 1);
            }

            return [...$doctor->toArray(), 'distance_km' => $distance];
        });

        return response()->json(['data' => $data]);
    }

    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'doctor_id' => ['required', 'integer', 'exists:users,id'],
            'specialty' => ['required', 'string', 'max:120'],
            'date' => ['required', 'date', 'after_or_equal:today'],
        ]);
        $date = Carbon::parse($data['date']);

        $schedules = DoctorSchedule::query()->where('medico_id', $data['doctor_id'])
            ->where('especialidad', $data['specialty'])
            ->where('activo', true)
            ->where('dia_semana', $date->isoWeekday())
            ->whereDate('vigente_desde', '<=', $date->toDateString())
            ->where(fn (Builder $query) => $query->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', $date->toDateString()))
            ->get();

        if (DB::table('doctor_absences')->where('doctor_id', $data['doctor_id'])
            ->whereDate('starts_on', '<=', $date->toDateString())
            ->whereDate('ends_on', '>=', $date->toDateString())->exists()) {
            return response()->json(['data' => []]);
        }

        $slots = [];
        $seenStarts = [];
        foreach ($schedules as $schedule) {
            $start = Carbon::parse($date->toDateString().' '.$schedule->hora_inicio);
            $end = Carbon::parse($date->toDateString().' '.$schedule->hora_fin);
            $duration = max(5, (int) $schedule->duracion_minutos);

            while ($start->copy()->addMinutes($duration)->lte($end)) {
                $slotEnd = $start->copy()->addMinutes($duration);
                $busy = Appointment::query()->where('medico_id', $schedule->medico_id)
                    ->whereIn('estado', self::ACTIVE_APPOINTMENT_STATES)
                    ->where('inicio_at', '<', $slotEnd)
                    ->where('fin_at', '>', $start)
                    ->exists();
                $slotKey = $start->toIso8601String();
                if (! $busy && $start->isFuture() && ! isset($seenStarts[$slotKey])) {
                    $seenStarts[$slotKey] = true;
                    $slots[] = [
                        'schedule_id' => $schedule->id,
                        'starts_at' => $start->toIso8601String(),
                        'ends_at' => $slotEnd->toIso8601String(),
                    ];
                }
                $start = $slotEnd;
            }
        }

        return response()->json(['data' => $slots]);
    }

    public function storeAppointment(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, ['patient', 'reception', 'admin'], true), 403);
        $rules = [
            'doctor_id' => ['required', 'integer', 'exists:users,id'],
            'schedule_id' => ['required', 'integer', 'exists:horarios_medicos,id'],
            'starts_at' => ['required', 'date', 'after:now'],
            'reason' => ['nullable', 'string', 'max:4000'],
            'patient' => ['required', 'array'],
            'patient.document_type' => ['required', 'string', 'max:20'],
            'patient.document_number' => ['required', 'string', 'max:40'],
            'patient.first_name' => ['required', 'string', 'max:120'],
            'patient.last_name' => ['required', 'string', 'max:120'],
            'patient.birth_date' => ['nullable', 'date', 'before:today'],
            'patient.phone' => ['nullable', 'string', 'max:30'],
        ];
        $data = $request->validate($rules, [
            'patient.birth_date.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'patient.birth_date.date' => 'Ingresa una fecha de nacimiento válida.',
        ], [
            'patient.birth_date' => 'fecha de nacimiento',
        ]);

        abort_unless(User::query()->whereKey($data['doctor_id'])->where('role', 'doctor')->exists(), 422, 'El usuario seleccionado no es médico.');

        $appointment = DB::transaction(function () use ($request, $data) {
            $schedule = DoctorSchedule::query()->whereKey($data['schedule_id'])->lockForUpdate()->firstOrFail();
            abort_unless(
                (int) $schedule->medico_id === (int) $data['doctor_id'] && $schedule->activo,
                422,
                'El horario no corresponde al médico o ya no está disponible.'
            );
            User::query()->whereKey($schedule->medico_id)->lockForUpdate()->firstOrFail();

            $start = Carbon::parse($data['starts_at']);
            $duration = (int) $schedule->duracion_minutos;
            abort_unless($duration >= 5, 422, 'La duración configurada para este horario no es válida.');
            $end = $start->copy()->addMinutes($duration);
            $scheduleStartMinutes = ((int) substr($schedule->hora_inicio, 0, 2) * 60)
                + (int) substr($schedule->hora_inicio, 3, 2);
            $requestedStartMinutes = ((int) $start->format('H') * 60) + (int) $start->format('i');
            $minutesFromScheduleStart = $requestedStartMinutes - $scheduleStartMinutes;
            abort_unless(
                $start->isoWeekday() === (int) $schedule->dia_semana
                    && $start->format('H:i:s') >= $schedule->hora_inicio
                    && $start->format('s') === '00'
                    && $minutesFromScheduleStart >= 0
                    && $minutesFromScheduleStart % $duration === 0
                    && $end->toDateString() === $start->toDateString()
                    && $end->format('H:i:s') <= $schedule->hora_fin
                    && $start->toDateString() >= $schedule->vigente_desde->toDateString()
                    && (! $schedule->vigente_hasta || $start->toDateString() <= $schedule->vigente_hasta->toDateString()),
                422,
                'La hora solicitada está fuera del horario del médico.'
            );

            $conflict = Appointment::query()->where('medico_id', $schedule->medico_id)
                ->whereIn('estado', self::ACTIVE_APPOINTMENT_STATES)
                ->where('inicio_at', '<', $end)->where('fin_at', '>', $start)
                ->lockForUpdate()->exists();
            abort_unless(! $conflict, 409, 'El horario acaba de ser reservado por otro paciente.');

            $patientData = $data['patient'];
            $patient = $request->user()->role === 'patient'
                ? Patient::query()->where('user_id', $request->user()->id)->lockForUpdate()->first()
                : null;
            $duplicateDocument = Patient::query()->where('numero_documento', $patientData['document_number'])
                ->when($patient, fn (Builder $query) => $query->where('id', '<>', $patient->id))
                ->exists();
            abort_unless(! $duplicateDocument, 409, 'El número de documento ya pertenece a otro paciente.');

            $patientAttributes = [
                'tipo_documento' => $patientData['document_type'],
                'numero_documento' => $patientData['document_number'],
                'nombres' => $patientData['first_name'],
                'apellidos' => $patientData['last_name'],
                'fecha_nacimiento' => $patientData['birth_date'] ?? null,
                'telefono' => $patientData['phone'] ?? null,
            ];

            if ($request->user()->role === 'patient') {
                if ($patient) {
                    $patient->fill($patientAttributes)->save();
                } else {
                    $patient = Patient::query()->create([
                        ...$patientAttributes,
                        'user_id' => $request->user()->id,
                        'email' => $request->user()->email,
                    ]);
                }
            } else {
                $patient = Patient::query()->firstOrCreate(
                    ['numero_documento' => $patientData['document_number']],
                    $patientAttributes
                );
                if (! $patient->wasRecentlyCreated) {
                    $patient->fill($patientAttributes)->save();
                }
            }

            $appointment = Appointment::query()->create([
                'paciente_id' => $patient->id,
                'medico_id' => $schedule->medico_id,
                'horario_medico_id' => $schedule->id,
                'especialidad' => $schedule->especialidad,
                'inicio_at' => $start,
                'fin_at' => $end,
                'estado' => 'Pendiente',
                'motivo_consulta' => $data['reason'] ?? null,
                'creada_por' => $request->user()->id,
            ]);

            $this->recordState($appointment, null, 'Pendiente', $request->user()->id);

            return $appointment;
        }, 3);

        return response()->json(['data' => $this->appointmentResource($appointment->load(['patient', 'doctor']), $request->user()->role)], 201);
    }

    public function appointments(Request $request): JsonResponse
    {
        $query = Appointment::query()->with(['patient', 'doctor', 'triage']);
        if ($request->user()->role === 'patient') {
            $query->whereIn('paciente_id', Patient::query()->where('user_id', $request->user()->id)->select('id'));
        } elseif ($request->user()->role === 'doctor') {
            $query->where('medico_id', $request->user()->id);
        }
        if ($request->filled('date')) {
            $request->validate(['date' => ['date']]);
            $query->whereDate('inicio_at', $request->input('date'));
        }
        if ($request->filled('status')) {
            $request->validate(['status' => ['in:'.implode(',', Appointment::STATES)]]);
            $query->where('estado', $request->input('status'));
        }

        return response()->json(['data' => $query->orderBy('inicio_at')->limit(100)->get()->map(
            fn ($appointment) => $this->appointmentResource($appointment, $request->user()->role)
        )]);
    }

    public function showAppointment(Request $request, int $id): JsonResponse
    {
        $appointment = $this->authorizedAppointment(
            $request,
            $id,
            ['patient', 'reception', 'nurse', 'doctor', 'admin']
        );

        return response()->json(['data' => $this->appointmentResource($appointment, $request->user()->role)]);
    }

    public function checkIn(Request $request, int $id): JsonResponse
    {
        return $this->transition($request, $id, ['Pendiente'], null, ['reception', 'admin'], function (Appointment $appointment) {
            abort_unless(! $appointment->check_in_at, 409, 'La llegada ya fue registrada.');
            $appointment->check_in_at = now();
        });
    }

    public function startTriage(Request $request, int $id): JsonResponse
    {
        return $this->transition($request, $id, ['Pendiente'], 'EnTriaje', ['nurse', 'admin'], function (Appointment $appointment) use ($request) {
            abort_unless($appointment->check_in_at, 409, 'Recepción debe registrar la llegada antes del triaje.');
            Triage::query()->firstOrCreate(
                ['cita_id' => $appointment->id],
                [
                    'enfermero_id' => $request->user()->id,
                    'modificado_por' => $request->user()->id,
                    'iniciado_at' => now(),
                ]
            );
        });
    }

    public function updateTriage(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'peso_kg' => ['nullable', 'numeric', 'between:0.1,500'],
            'altura_cm' => ['nullable', 'numeric', 'between:20,280'],
            'temperatura_c' => ['nullable', 'numeric', 'between:25,45'],
            'presion_sistolica' => ['nullable', 'integer', 'between:30,300'],
            'presion_diastolica' => ['nullable', 'integer', 'between:20,200'],
            'frecuencia_cardiaca' => ['nullable', 'integer', 'between:20,250'],
            'frecuencia_respiratoria' => ['nullable', 'integer', 'between:4,80'],
            'saturacion_oxigeno' => ['nullable', 'numeric', 'between:0,100'],
            'dolor_escala' => ['nullable', 'integer', 'between:0,10'],
            'notas' => ['nullable', 'string', 'max:4000'],
        ]);

        $triage = DB::transaction(function () use ($request, $id, $data) {
            $appointment = Appointment::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $this->authorizeAppointmentOwner($request, $appointment);
            $isNurse = in_array($request->user()->role, ['nurse', 'admin'], true);
            abort_unless(
                $isNurse ? $appointment->estado === 'EnTriaje' : $appointment->estado === 'EnConsulta',
                409,
                $isNurse ? 'El triaje no está activo.' : 'El paciente no está en consulta.'
            );
            $triage = Triage::query()->where('cita_id', $appointment->id)->lockForUpdate()->firstOrFail();
            if ($isNurse) {
                abort_unless(! $triage->finalizado_at, 409, 'El triaje ya fue finalizado.');
            }
            $triage->fill([...$data, 'modificado_por' => $request->user()->id])->save();
            $appointment->increment('version');

            return $triage->fresh();
        }, 3);

        return response()->json(['data' => $triage]);
    }

    public function completeTriage(Request $request, int $id): JsonResponse
    {
        return $this->transition($request, $id, ['EnTriaje'], 'EsperandoDoctor', ['nurse', 'admin'], function (Appointment $appointment) {
            $triage = Triage::query()->where('cita_id', $appointment->id)->lockForUpdate()->firstOrFail();
            abort_unless(
                $triage->presion_sistolica !== null
                    || $triage->temperatura_c !== null
                    || $triage->frecuencia_cardiaca !== null,
                422,
                'Registre al menos un signo vital antes de finalizar el triaje.'
            );
            $triage->finalizado_at = now();
            $triage->save();
        });
    }

    public function doctorQueue(Request $request): JsonResponse
    {
        $date = $request->validate(['date' => ['nullable', 'date']])['date'] ?? now()->toDateString();
        $query = Appointment::query()->with(['patient', 'doctor', 'triage'])
            ->where('estado', 'EsperandoDoctor')->whereDate('inicio_at', $date);
        if ($request->user()->role === 'doctor') {
            $query->where('medico_id', $request->user()->id);
        }

        return response()->json([
            'data' => $query->orderByRaw('CASE WHEN check_in_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('check_in_at')->orderBy('inicio_at')->get()
                ->map(fn ($appointment) => $this->appointmentResource($appointment, $request->user()->role)),
            'polled_at' => now()->toIso8601String(),
        ]);
    }

    public function callPatient(Request $request, int $id): JsonResponse
    {
        return $this->transition($request, $id, ['Pendiente', 'EsperandoDoctor'], 'EnConsulta', ['doctor', 'admin'], function (Appointment $appointment) use ($request) {
            Consultation::query()->firstOrCreate(
                ['cita_id' => $appointment->id],
                [
                    'medico_id' => $request->user()->id,
                    'triaje_id' => optional($appointment->triage)->id,
                    'evaluacion' => '',
                    'diagnostico_texto' => '',
                    'iniciada_at' => now(),
                ]
            );
        });
    }

    public function cancelAppointment(Request $request, int $id): JsonResponse
    {
        return $this->transition(
            $request,
            $id,
            ['Pendiente', 'EnTriaje', 'EsperandoDoctor'],
            'Cancelada',
            ['patient', 'reception', 'doctor', 'admin']
        );
    }

    public function clinicalSummary(Request $request, int $id): JsonResponse
    {
        $appointment = $this->authorizedAppointment($request, $id, ['doctor', 'admin']);
        abort_unless($appointment->estado === 'EnConsulta', 409, 'La cita no está en consulta.');

        return response()->json(['data' => $this->appointmentResource($appointment->load(['patient', 'triage', 'consultation']), $request->user()->role)]);
    }

    public function saveConsultation(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'motivo' => ['nullable', 'string', 'max:4000'],
            'historia_enfermedad' => ['nullable', 'string', 'max:10000'],
            'evaluacion' => ['required', 'string', 'max:12000'],
            'diagnostico_cie10' => ['nullable', 'string', 'max:10'],
            'diagnostico_texto' => ['required', 'string', 'max:4000'],
            'diagnostico_secundario_cie10' => ['nullable', 'string', 'max:10'],
            'diagnostico_secundario_texto' => ['nullable', 'string', 'max:4000'],
            'plan' => ['nullable', 'string', 'max:8000'],
            'seguimiento' => ['nullable', 'string', 'max:4000'],
            'treatment_name' => ['nullable', 'string', 'max:180'],
            'treatment_instructions' => ['nullable', 'string', 'max:4000'],
            'treatment_starts_on' => ['nullable', 'date'],
            'treatment_ends_on' => ['nullable', 'date', 'after_or_equal:treatment_starts_on'],
            'routine_am' => ['sometimes', 'boolean'],
            'routine_pm' => ['sometimes', 'boolean'],
            'follow_up_on' => ['nullable', 'date', 'after_or_equal:today'],
        ]);
        $data['routine_am'] = $request->boolean('routine_am');
        $data['routine_pm'] = $request->boolean('routine_pm');
        abort_unless(
            ! ($data['routine_am'] || $data['routine_pm'])
                || (filled($data['treatment_name'] ?? null) && filled($data['treatment_starts_on'] ?? null)),
            422,
            'Indique el tratamiento y la fecha de inicio para activar recordatorios.'
        );

        $this->authorizedAppointment($request, $id, ['doctor', 'admin']);
        $consultation = DB::transaction(function () use ($request, $id, $data) {
            $appointment = Appointment::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $this->authorizeAppointmentOwner($request, $appointment);
            $consultation = $this->activeConsultation($appointment);
            $consultation->fill($data)->save();

            return $consultation->fresh();
        }, 3);

        return response()->json(['data' => $consultation->fresh()]);
    }

    public function storePrescription(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'indicaciones' => ['nullable', 'string', 'max:4000'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.medicamento' => ['required', 'string', 'max:180'],
            'items.*.concentracion' => ['nullable', 'string', 'max:100'],
            'items.*.forma_farmaceutica' => ['nullable', 'string', 'max:80'],
            'items.*.dosis' => ['required', 'string', 'max:120'],
            'items.*.via' => ['nullable', 'string', 'max:50'],
            'items.*.frecuencia' => ['required', 'string', 'max:120'],
            'items.*.duracion' => ['required', 'string', 'max:100'],
            'items.*.cantidad' => ['nullable', 'string', 'max:80'],
            'items.*.instrucciones' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->authorizedAppointment($request, $id, ['doctor', 'admin']);
        $prescription = DB::transaction(function () use ($request, $id, $data) {
            $appointment = Appointment::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $this->authorizeAppointmentOwner($request, $appointment);
            $consultation = $this->activeConsultation($appointment);
            $prescription = Prescription::query()->create([
                'consulta_id' => $consultation->id,
                'prescriptor_id' => $request->user()->id,
                'indicaciones' => $data['indicaciones'] ?? null,
                'emitida_at' => now(),
            ]);
            $prescription->items()->createMany($data['items']);

            return $prescription->load('items');
        });

        return response()->json(['data' => $prescription], 201);
    }

    public function storeOrder(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'tipo' => ['required', 'in:Laboratorio,Imagen'],
            'indicacion_clinica' => ['nullable', 'string', 'max:4000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.codigo' => ['nullable', 'string', 'max:50'],
            'items.*.nombre' => ['required', 'string', 'max:180'],
            'items.*.indicaciones' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->authorizedAppointment($request, $id, ['doctor', 'admin']);
        $order = DB::transaction(function () use ($request, $id, $data) {
            $appointment = Appointment::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $this->authorizeAppointmentOwner($request, $appointment);
            $consultation = $this->activeConsultation($appointment);
            $order = LabOrder::query()->create([
                'consulta_id' => $consultation->id,
                'medico_id' => $request->user()->id,
                'tipo' => $data['tipo'],
                'indicacion_clinica' => $data['indicacion_clinica'] ?? null,
                'emitida_at' => now(),
            ]);
            $order->items()->createMany($data['items']);

            return $order->load('items');
        });

        return response()->json(['data' => $order], 201);
    }

    public function storeCertificate(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'tipo' => ['required', 'string', 'max:40'],
            'desde' => ['required', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'dias_autorizados' => ['nullable', 'integer', 'between:1,365'],
            'observaciones' => ['nullable', 'string', 'max:4000'],
        ]);
        if (! empty($data['dias_autorizados']) && empty($data['hasta'])) {
            $data['hasta'] = Carbon::parse($data['desde'])->addDays($data['dias_autorizados'] - 1)->toDateString();
        }
        $this->authorizedAppointment($request, $id, ['doctor', 'admin']);
        $certificate = DB::transaction(function () use ($request, $id, $data) {
            $appointment = Appointment::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $this->authorizeAppointmentOwner($request, $appointment);
            $consultation = $this->activeConsultation($appointment);
            abort_unless(! MedicalCertificate::query()->where('consulta_id', $consultation->id)->exists(), 409, 'Esta consulta ya tiene un certificado.');

            return MedicalCertificate::query()->create([
                ...$data,
                'consulta_id' => $consultation->id,
                'medico_id' => $request->user()->id,
                'numero' => 'CERT-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'emitido_at' => now(),
            ]);
        }, 3);

        return response()->json(['data' => $certificate], 201);
    }

    public function completeConsultation(Request $request, int $id): JsonResponse
    {
        return $this->transition($request, $id, ['EnConsulta'], 'Finalizada', ['doctor', 'admin'], function (Appointment $appointment) {
            $consultation = Consultation::query()->where('cita_id', $appointment->id)->lockForUpdate()->firstOrFail();
            abort_unless(trim($consultation->evaluacion) !== '' && trim($consultation->diagnostico_texto) !== '', 422, 'Guarde la evaluación y el diagnóstico antes de finalizar.');
            $consultation->finalizada_at = now();
            $consultation->save();
        });
    }

    public function storeSchedule(Request $request): JsonResponse
    {
        $data = $request->validate([
            'doctor_id' => ['nullable', 'integer', 'exists:users,id'],
            'specialty' => ['required', 'string', 'max:120'],
            'weekdays' => ['required_without:weekday', 'array', 'min:1'],
            'weekdays.*' => ['required', 'integer', 'between:1,7', 'distinct'],
            'weekday' => ['required_without:weekdays', 'nullable', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'duration_minutes' => ['required', 'integer', 'between:5,240'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'site' => ['nullable', 'string', 'max:120'],
        ]);
        $doctorId = $request->user()->role === 'doctor'
            ? $request->user()->id
            : ($data['doctor_id'] ?? null);
        abort_unless($doctorId && User::query()->whereKey($doctorId)->where('role', 'doctor')->exists(), 422, 'El usuario seleccionado no es médico.');

        $weekdays = array_values(array_unique(array_map(
            'intval',
            $data['weekdays'] ?? [$data['weekday']]
        )));

        $schedules = DB::transaction(function () use ($weekdays, $doctorId, $data) {
            return collect($weekdays)->map(function (int $weekday) use ($doctorId, $data) {
                $scheduleData = [
                    'medico_id' => $doctorId,
                    'especialidad' => $data['specialty'],
                    'dia_semana' => $weekday,
                    'hora_inicio' => $data['start_time'],
                    'hora_fin' => $data['end_time'],
                    'duracion_minutos' => $data['duration_minutes'],
                    'vigente_desde' => $data['valid_from'],
                    'vigente_hasta' => $data['valid_until'] ?? null,
                    'sede' => $data['site'] ?? null,
                    'activo' => true,
                ];
                $existing = DoctorSchedule::query()
                    ->where('medico_id', $doctorId)
                    ->where('especialidad', $scheduleData['especialidad'])
                    ->where('dia_semana', $weekday)
                    ->where('hora_inicio', $scheduleData['hora_inicio'])
                    ->where('hora_fin', $scheduleData['hora_fin'])
                    ->where('duracion_minutos', $scheduleData['duracion_minutos'])
                    ->whereDate('vigente_desde', $scheduleData['vigente_desde'])
                    ->where(function (Builder $query) use ($scheduleData) {
                        if ($scheduleData['vigente_hasta']) {
                            $query->whereDate('vigente_hasta', $scheduleData['vigente_hasta']);
                        } else {
                            $query->whereNull('vigente_hasta');
                        }
                    })
                    ->where('sede', $scheduleData['sede'])
                    ->where('activo', true)
                    ->first();

                return $existing ?? DoctorSchedule::query()->create($scheduleData);
            });
        });

        return response()->json(['data' => $schedules], 201);
    }

    public function doctorDashboard(Request $request): JsonResponse
    {
        $date = $request->validate(['date' => ['nullable', 'date']])['date'] ?? now()->toDateString();
        $appointments = Appointment::query()->with(['patient', 'doctor', 'triage'])
            ->where('medico_id', $request->user()->id)
            ->whereDate('inicio_at', $date)
            ->orderBy('inicio_at')
            ->get();
        $waiting = $appointments->where('estado', 'EsperandoDoctor');
        $callable = $appointments->whereIn('estado', ['Pendiente', 'EsperandoDoctor']);
        $next = $callable->first();

        return response()->json([
            'data' => [
                'stats' => [
                    'attended' => $appointments->where('estado', 'Finalizada')->count(),
                    'waiting' => $waiting->count(),
                    'pending' => $appointments->where('estado', 'Pendiente')->count(),
                    'next_patient' => $next?->patient?->nombres,
                    'next_time' => $next?->inicio_at?->format('H:i'),
                ],
                'appointments' => $appointments->map(
                    fn (Appointment $appointment) => $this->appointmentResource($appointment, 'doctor')
                ),
            ],
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function searchPatients(Request $request): JsonResponse
    {
        $query = $request->validate(['q' => ['required', 'string', 'min:2', 'max:120']])['q'];
        $patients = Patient::query()
            ->where(function (Builder $builder) use ($query) {
                $builder->where('numero_documento', 'like', '%'.$query.'%')
                    ->orWhere('nombres', 'like', '%'.$query.'%')
                    ->orWhere('apellidos', 'like', '%'.$query.'%')
                    ->orWhereRaw('CAST(id AS TEXT) LIKE ?', ['%'.$query.'%']);
            })
            ->orderBy('apellidos')->orderBy('nombres')->limit(30)->get();

        return response()->json(['data' => $patients->map(fn (Patient $patient) => [
            'id' => $patient->id,
            'display_name' => trim($patient->nombres.' '.$patient->apellidos),
            'document' => $patient->numero_documento,
            'birth_date' => $patient->fecha_nacimiento?->toDateString(),
        ])]);
    }

    public function patientHistory(Request $request, int $patientId): JsonResponse
    {
        $patient = Patient::query()->findOrFail($patientId);
        abort_unless(
            Appointment::query()->where('paciente_id', $patient->id)
                ->where('medico_id', $request->user()->id)->exists(),
            403,
            'No tienes acceso a la historia clínica de este paciente.'
        );

        $consultations = Consultation::query()
            ->whereHas('appointment', fn (Builder $query) => $query->where('paciente_id', $patient->id))
            ->with(['appointment.doctor', 'appointment.triage', 'prescriptions.items', 'orders.items', 'certificate', 'treatmentCheckins'])
            ->orderByDesc('iniciada_at')->limit(100)->get();
        $evaluations = Evaluacion::query()
            ->where('user_id', $patient->user_id)
            ->with('evolutionPhotos')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        return response()->json([
            'patient' => [
                'id' => $patient->id,
                'name' => trim($patient->nombres.' '.$patient->apellidos),
                'document' => $patient->numero_documento,
                'birth_date' => $patient->fecha_nacimiento?->toDateString(),
                'allergies' => $patient->alergias,
                'background' => $patient->antecedentes_relevantes,
            ],
            'evaluations' => $evaluations->map(fn (Evaluacion $evaluation) => [
                'id' => $evaluation->id,
                'date' => $evaluation->created_at?->toIso8601String(),
                'location' => $evaluation->ubicacion_anatomica,
                'score' => $evaluation->puntaje_total,
                'risk_level' => $evaluation->nivel_riesgo,
                'answers' => [
                    'asymmetry' => $evaluation->asimetria,
                    'irregular_borders' => $evaluation->bordes,
                    'multiple_colors' => $evaluation->color,
                    'diameter' => $evaluation->diametro,
                    'evolution' => $evaluation->evolucion,
                    'warning_symptoms' => $evaluation->sintomas_alarma,
                    'family_history' => $evaluation->antecedentes_familiares,
                ],
                'image_url' => $evaluation->imagen_facial_path
                    ? route('medical.evaluation.image', ['evaluationId' => $evaluation->id])
                    : null,
                'evolution_photos' => $evaluation->evolutionPhotos->map(fn (PatientEvolutionPhoto $photo) => [
                    'id' => $photo->id,
                    'taken_at' => $photo->taken_at?->toDateString(),
                    'caption' => $photo->caption,
                    'image_url' => route('medical.evolution-photo.image', ['photo' => $photo->id]),
                ])->values(),
                'ai_status' => $evaluation->ia2_status,
                'ai_result' => $evaluation->ia2_resultado,
                'ai_processed_at' => $evaluation->ia2_procesado_en?->toIso8601String(),
            ]),
            'timeline' => $consultations->map(fn (Consultation $consultation) => [
                'id' => $consultation->id,
                'date' => $consultation->iniciada_at?->toIso8601String(),
                'doctor' => $consultation->appointment?->doctor?->name,
                'specialty' => $consultation->appointment?->especialidad,
                'diagnosis_code' => $consultation->diagnostico_cie10,
                'diagnosis' => $consultation->diagnostico_texto,
                'treatment_name' => $consultation->treatment_name,
                'follow_up_on' => $consultation->follow_up_on?->toDateString(),
                'adherence_percent' => $this->treatmentAdherencePercent($consultation),
                'secondary_diagnosis_code' => $consultation->diagnostico_secundario_cie10,
                'secondary_diagnosis' => $consultation->diagnostico_secundario_texto,
                'evaluation' => $consultation->evaluacion,
                'vitals' => $consultation->appointment?->triage,
                'prescriptions' => $consultation->prescriptions->map(fn (Prescription $prescription) => [
                    'id' => $prescription->id,
                    'date' => $prescription->emitida_at?->toIso8601String(),
                    'items' => $prescription->items->map(fn ($item) => [
                        'medicine' => $item->medicamento,
                        'dose' => $item->dosis,
                        'frequency' => $item->frecuencia,
                        'duration' => $item->duracion,
                    ]),
                    'pdf_url' => route('medical.document.pdf', ['type' => 'prescription', 'id' => $prescription->id]),
                ]),
                'orders' => $consultation->orders->map(fn (LabOrder $order) => [
                    'id' => $order->id,
                    'type' => $order->tipo,
                    'date' => $order->emitida_at?->toIso8601String(),
                    'items' => $order->items->pluck('nombre'),
                ]),
                'certificate' => $consultation->certificate ? [
                    'id' => $consultation->certificate->id,
                    'number' => $consultation->certificate->numero,
                    'pdf_url' => route('medical.document.pdf', ['type' => 'certificate', 'id' => $consultation->certificate->id]),
                ] : null,
            ]),
            'attachments' => DB::table('medical_attachments')->where('patient_id', $patient->id)
                ->orderByDesc('created_at')->get()->map(fn ($attachment) => [
                    'id' => $attachment->id,
                    'category' => $attachment->category,
                    'name' => $attachment->original_name,
                    'mime_type' => $attachment->mime_type,
                    'uploaded_at' => $attachment->created_at,
                    'download_url' => route('medical.attachment.download', ['attachmentId' => $attachment->id]),
                ]),
        ]);
    }

    public function evaluationImage(Request $request, int $evaluationId)
    {
        $evaluation = Evaluacion::query()->findOrFail($evaluationId);
        abort_unless($evaluation->imagen_facial_path, 404);
        abort_unless(
            Patient::query()->where('user_id', $evaluation->user_id)
                ->whereHas('appointments', fn (Builder $query) => $query->where('medico_id', $request->user()->id))
                ->exists(),
            403,
            'No tienes acceso a esta imagen clínica.'
        );
        abort_unless(Storage::disk('local')->exists($evaluation->imagen_facial_path), 404, 'La imagen ya no está disponible.');

        return Storage::disk('local')->response($evaluation->imagen_facial_path, null, [
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storePatientAttachment(Request $request, int $patientId): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:10240'],
            'category' => ['required', 'in:Laboratorio,Imagen,Otro'],
            'consultation_id' => ['nullable', 'integer', 'exists:consultas,id'],
        ]);
        $patient = Patient::query()->findOrFail($patientId);
        $consultationId = $data['consultation_id'] ?? null;
        if ($consultationId) {
            abort_unless(
                Consultation::query()->whereKey($consultationId)
                    ->whereHas('appointment', fn (Builder $query) => $query->where('paciente_id', $patient->id))
                    ->exists(),
                422,
                'La consulta no corresponde a este paciente.'
            );
        }
        $file = $request->file('file');
        $path = $file->store('clinical-attachments/'.$patient->id, 'local');
        $attachmentId = DB::table('medical_attachments')->insertGetId([
            'patient_id' => $patient->id,
            'consultation_id' => $consultationId,
            'uploaded_by' => $request->user()->id,
            'category' => $data['category'],
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 255, ''),
            'file_path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['data' => ['id' => $attachmentId]], 201);
    }

    public function downloadPatientAttachment(Request $request, int $attachmentId)
    {
        $attachment = DB::table('medical_attachments')->find($attachmentId);
        abort_unless($attachment, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404, 'El archivo ya no está disponible.');

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    public function doctorCalendar(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);
        $appointments = Appointment::query()->with('patient')
            ->where('medico_id', $request->user()->id)
            ->whereBetween('inicio_at', [
                Carbon::parse($data['from'])->startOfDay(),
                Carbon::parse($data['to'])->endOfDay(),
            ])->orderBy('inicio_at')->limit(500)->get();

        return response()->json(['data' => $appointments->map(
            fn (Appointment $appointment) => $this->appointmentResource($appointment, 'doctor')
        )]);
    }

    public function doctorCalendarValidity(Request $request): JsonResponse
    {
        $schedules = DoctorSchedule::query()
            ->where('medico_id', $request->user()->id)
            ->get(['vigente_desde', 'vigente_hasta']);

        if ($schedules->isEmpty()) {
            return response()->json([
                'data' => [],
                'meta' => ['from' => null, 'to' => null, 'current_page' => 1, 'last_page' => 1, 'total' => 0],
            ]);
        }

        $from = $schedules->min(fn (DoctorSchedule $schedule) => $schedule->vigente_desde->toDateString());
        $hasOpenEndedSchedule = $schedules->contains(fn (DoctorSchedule $schedule) => $schedule->vigente_hasta === null);
        $to = $hasOpenEndedSchedule
            ? null
            : $schedules->max(fn (DoctorSchedule $schedule) => $schedule->vigente_hasta->toDateString());

        $appointments = Appointment::query()
            ->with('patient')
            ->where('medico_id', $request->user()->id)
            ->where('inicio_at', '>=', Carbon::parse($from)->startOfDay())
            ->when($to, fn (Builder $query) => $query->where('inicio_at', '<=', Carbon::parse($to)->endOfDay()))
            ->orderBy('inicio_at')
            ->paginate(100);

        return response()->json([
            'data' => $appointments->getCollection()->map(
                fn (Appointment $appointment) => $this->appointmentResource($appointment, 'doctor')
            )->values(),
            'meta' => [
                'from' => $from,
                'to' => $to,
                'current_page' => $appointments->currentPage(),
                'last_page' => $appointments->lastPage(),
                'total' => $appointments->total(),
            ],
        ]);
    }

    public function doctorSchedules(Request $request): JsonResponse
    {
        return response()->json([
            'data' => DoctorSchedule::query()->where('medico_id', $request->user()->id)
                ->orderBy('dia_semana')->orderBy('hora_inicio')->get(),
        ]);
    }

    public function deactivateSchedule(Request $request, int $scheduleId): JsonResponse
    {
        $schedule = DoctorSchedule::query()->where('medico_id', $request->user()->id)->findOrFail($scheduleId);
        $schedule->activo = false;
        $schedule->save();

        return response()->json(['message' => 'Horario desactivado.']);
    }

    public function doctorAbsences(Request $request): JsonResponse
    {
        return response()->json(['data' => DB::table('doctor_absences')
            ->where('doctor_id', $request->user()->id)->orderBy('starts_on')->get()]);
    }

    public function storeDoctorAbsence(Request $request): JsonResponse
    {
        $data = $request->validate([
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:160'],
        ]);
        $absence = DB::table('doctor_absences')->insertGetId([
            'doctor_id' => $request->user()->id,
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'reason' => $data['reason'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('doctor_absences')->find($absence)], 201);
    }

    public function doctorReports(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $query = Consultation::query()->with(['appointment.patient', 'prescriptions', 'orders', 'certificate'])
            ->where('medico_id', $request->user()->id)
            ->whereNotNull('finalizada_at')
            ->orderByDesc('finalizada_at');
        if (! empty($data['from'])) {
            $query->whereDate('finalizada_at', '>=', $data['from']);
        }
        if (! empty($data['to'])) {
            $query->whereDate('finalizada_at', '<=', $data['to']);
        }

        return response()->json(['data' => $query->limit(500)->get()->map(fn (Consultation $consultation) => [
            'id' => $consultation->id,
            'date' => $consultation->finalizada_at?->toIso8601String(),
            'patient' => $consultation->appointment?->patient
                ? trim($consultation->appointment->patient->nombres.' '.$consultation->appointment->patient->apellidos) : 'Paciente',
            'diagnosis' => $consultation->diagnostico_texto,
            'prescriptions' => $consultation->prescriptions->map(fn (Prescription $prescription) => [
                'id' => $prescription->id,
                'pdf_url' => route('medical.document.pdf', ['type' => 'prescription', 'id' => $prescription->id]),
            ]),
            'certificate' => $consultation->certificate ? [
                'id' => $consultation->certificate->id,
                'pdf_url' => route('medical.document.pdf', ['type' => 'certificate', 'id' => $consultation->certificate->id]),
            ] : null,
        ])]);
    }

    public function updateProfessionalProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'professional_specialty' => ['nullable', 'string', 'max:120'],
            'medical_license_number' => ['nullable', 'string', 'max:80'],
            'professional_phone' => ['nullable', 'string', 'max:30'],
            'signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'clinic_address' => ['nullable', 'string', 'max:255'],
            'clinic_city' => ['nullable', 'string', 'max:120'],
            'clinic_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'clinic_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'consultation_mode' => ['sometimes', 'in:presencial,virtual,ambas'],
        ]);
        $data['consultation_mode'] ??= $request->user()->consultation_mode ?? 'presencial';
        abort_unless(
            is_null($data['clinic_latitude'] ?? null) === is_null($data['clinic_longitude'] ?? null),
            422,
            'Registre latitud y longitud juntas para guardar la ubicación del consultorio.'
        );
        $user = $request->user();
        $user->fill(collect($data)->except('signature')->all());
        if ($request->hasFile('signature')) {
            $path = $request->file('signature')->store('specialist-signatures/'.$user->id, 'public');
            $user->professional_signature_path = $path;
        }
        $user->save();

        return response()->json(['data' => [
            'name' => $user->name,
            'professional_specialty' => $user->professional_specialty,
            'medical_license_number' => $user->medical_license_number,
            'professional_phone' => $user->professional_phone,
            'clinic_address' => $user->clinic_address,
            'clinic_city' => $user->clinic_city,
            'clinic_latitude' => $user->clinic_latitude,
            'clinic_longitude' => $user->clinic_longitude,
            'consultation_mode' => $user->consultation_mode,
            'signature_url' => $user->professional_signature_path
                ? Storage::disk('public')->url($user->professional_signature_path) : null,
        ]]);
    }

    public function patientReminders(Request $request): JsonResponse
    {
        $today = now()->toDateString();
        $consultations = Consultation::query()
            ->with(['appointment.doctor', 'treatmentCheckins'])
            ->whereNotNull('finalizada_at')
            ->whereHas('appointment.patient', fn (Builder $query) => $query
                ->where('user_id', $request->user()->id))
            ->where(function (Builder $query) use ($today) {
                $query->where(function (Builder $active) use ($today) {
                    $active->whereNotNull('treatment_name')
                        ->where(function (Builder $dates) use ($today) {
                            $dates->whereNull('treatment_starts_on')->orWhereDate('treatment_starts_on', '<=', $today);
                        })
                        ->where(function (Builder $dates) use ($today) {
                            $dates->whereNull('treatment_ends_on')->orWhereDate('treatment_ends_on', '>=', $today);
                        });
                })->orWhereBetween('follow_up_on', [$today, now()->addDays(3)->toDateString()]);
            })
            ->orderByDesc('finalizada_at')
            ->limit(100)
            ->get();

        $plans = $consultations->map(function (Consultation $consultation) use ($today) {
            $start = ($consultation->treatment_starts_on ?? $consultation->finalizada_at)->toDateString();
            $routineActive = $consultation->treatment_name
                && $start <= $today
                && (! $consultation->treatment_ends_on || $consultation->treatment_ends_on->toDateString() >= $today);
            $enabledPeriods = collect([
                'am' => $consultation->routine_am,
                'pm' => $consultation->routine_pm,
            ])->filter(fn (bool $enabled) => $enabled && $routineActive)->keys();
            $checksToday = $consultation->treatmentCheckins
                ->filter(fn (TreatmentCheckin $checkin) => $checkin->checkin_date->toDateString() === $today)
                ->pluck('period')->all();
            $tasks = $enabledPeriods->map(fn (string $period) => [
                'period' => $period,
                'label' => $period === 'am' ? 'Rutina de la mañana' : 'Rutina de la noche',
                'checked_in' => in_array($period, $checksToday, true),
            ])->values();

            return [
                'consultation_id' => $consultation->id,
                'treatment_name' => $consultation->treatment_name,
                'instructions' => $consultation->treatment_instructions,
                'doctor' => $consultation->appointment?->doctor?->name,
                'start_date' => $consultation->treatment_starts_on?->toDateString(),
                'end_date' => $consultation->treatment_ends_on?->toDateString(),
                'follow_up_on' => $consultation->follow_up_on?->toDateString(),
                'adherence_percent' => $this->treatmentAdherencePercent($consultation),
                'today_tasks' => $tasks,
                'follow_up_reminder' => $consultation->follow_up_on
                    && $consultation->follow_up_on->betweenIncluded(now()->startOfDay(), now()->addDays(3)->endOfDay()),
            ];
        })->values();

        return response()->json(['data' => $plans]);
    }

    private function treatmentAdherencePercent(Consultation $consultation): int
    {
        $periods = collect([
            'am' => $consultation->routine_am,
            'pm' => $consultation->routine_pm,
        ])->filter()->keys();
        if (! $consultation->treatment_name || $periods->isEmpty()) {
            return 0;
        }

        $today = now()->toDateString();
        $start = ($consultation->treatment_starts_on ?? $consultation->finalizada_at)?->toDateString();
        if (! $start || $start > $today) {
            return 0;
        }
        $end = min($consultation->treatment_ends_on?->toDateString() ?? $today, $today);
        if ($start > $end) {
            return 0;
        }

        $expected = (Carbon::parse($start)->diffInDays(Carbon::parse($end)) + 1) * $periods->count();
        $completed = $consultation->treatmentCheckins
            ->filter(fn (TreatmentCheckin $checkin) => $periods->contains($checkin->period)
                && $checkin->checkin_date->toDateString() >= $start
                && $checkin->checkin_date->toDateString() <= $end)
            ->count();

        return (int) round($completed * 100 / $expected);
    }

    private function distanceInKilometers(float $latitude, float $longitude, float $otherLatitude, float $otherLongitude): float
    {
        $latitudeDelta = deg2rad($otherLatitude - $latitude);
        $longitudeDelta = deg2rad($otherLongitude - $longitude);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($otherLatitude)) * sin($longitudeDelta / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function storeTreatmentCheckin(Request $request): JsonResponse
    {
        $data = $request->validate([
            'consultation_id' => ['required', 'integer', 'exists:consultas,id'],
            'period' => ['required', 'in:am,pm'],
        ]);
        $consultation = Consultation::query()
            ->with('appointment.patient')
            ->whereKey($data['consultation_id'])
            ->whereNotNull('finalizada_at')
            ->firstOrFail();
        abort_unless((int) $consultation->appointment?->patient?->user_id === (int) $request->user()->id, 403);
        abort_unless(
            $data['period'] === 'am' ? $consultation->routine_am : $consultation->routine_pm,
            422,
            'Ese horario no forma parte de la rutina prescrita.'
        );
        $today = now()->toDateString();
        abort_unless(
            (! $consultation->treatment_starts_on || $consultation->treatment_starts_on->toDateString() <= $today)
                && (! $consultation->treatment_ends_on || $consultation->treatment_ends_on->toDateString() >= $today),
            422,
            'La rutina no está activa en la fecha de hoy.'
        );

        $inserted = DB::table('treatment_checkins')->insertOrIgnore([
            'consulta_id' => $consultation->id,
            'patient_user_id' => $request->user()->id,
            'checkin_date' => $today,
            'period' => $data['period'],
            'checked_in_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $checkin = TreatmentCheckin::query()
            ->where('consulta_id', $consultation->id)
            ->whereDate('checkin_date', $today)
            ->where('period', $data['period'])
            ->firstOrFail();

        return response()->json([
            'data' => $checkin,
            'already_checked_in' => $inserted === 0,
        ]);
    }

    public function documentPdf(Request $request, string $type, int $id)
    {
        abort_unless(in_array($type, ['prescription', 'certificate'], true), 404);
        if ($type === 'prescription') {
            $document = Prescription::query()->with(['items', 'consultation.appointment.patient', 'consultation.appointment.doctor'])->findOrFail($id);
            $appointment = $document->consultation->appointment;
            $view = 'medical.documents.prescription';
        } else {
            $document = MedicalCertificate::query()->with(['consultation.appointment.patient', 'consultation.appointment.doctor'])->findOrFail($id);
            $appointment = $document->consultation->appointment;
            $view = 'medical.documents.certificate';
        }

        if ($request->user()->role === 'patient') {
            abort_unless((int) optional($appointment->patient)->user_id === (int) $request->user()->id, 403, 'No autorizado para ver este documento.');
        } elseif ($request->user()->role === 'doctor') {
            abort_unless((int) $appointment->medico_id === (int) $request->user()->id, 403, 'No autorizado para ver este documento.');
        }

        return Pdf::loadView($view, ['document' => $document])->stream(
            $type.'-'.$document->getKey().'.pdf'
        );
    }

    private function transition(Request $request, int $id, array $from, ?string $to, array $roles, ?callable $beforeChange = null): JsonResponse
    {
        $appointment = $this->authorizedAppointment($request, $id, $roles);

        $appointment = DB::transaction(function () use ($request, $id, $from, $to, $beforeChange) {
            $appointment = Appointment::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            $this->authorizeAppointmentOwner($request, $appointment);
            abort_unless(in_array($appointment->estado, $from, true), 409, 'La cita cambió de estado. Actualice la vista e intente de nuevo.');
            if ($beforeChange) {
                $beforeChange($appointment);
            }
            $previous = $appointment->estado;
            if ($to !== null) {
                $appointment->estado = $to;
            }
            $appointment->version++;
            $appointment->save();
            if ($to !== null) {
                $this->recordState($appointment, $previous, $to, $request->user()->id);
            }

            return $appointment->load(['patient', 'doctor', 'triage']);
        }, 3);

        return response()->json(['data' => $this->appointmentResource($appointment, $request->user()->role)]);
    }

    private function authorizedAppointment(Request $request, int $id, array $roles): Appointment
    {
        abort_unless(in_array($request->user()->role, $roles, true), 403);
        $appointment = Appointment::query()->with(['patient', 'triage', 'consultation'])->findOrFail($id);
        $this->authorizeAppointmentOwner($request, $appointment);

        return $appointment;
    }

    private function authorizeAppointmentOwner(Request $request, Appointment $appointment): void
    {
        if ($request->user()->role === 'doctor') {
            abort_unless((int) $appointment->medico_id === (int) $request->user()->id, 403);
        }
        if ($request->user()->role === 'patient') {
            abort_unless((int) optional($appointment->patient)->user_id === (int) $request->user()->id, 403);
        }
    }

    private function activeConsultation(Appointment $appointment): Consultation
    {
        abort_unless($appointment->estado === 'EnConsulta', 409, 'La cita debe estar en consulta.');
        $consultation = Consultation::query()->where('cita_id', $appointment->id)->lockForUpdate()->firstOrFail();
        abort_unless(! $consultation->finalizada_at, 409, 'La consulta ya está finalizada.');

        return $consultation;
    }

    private function recordState(Appointment $appointment, ?string $previous, string $next, int $actorId): void
    {
        AppointmentStateHistory::query()->create([
            'cita_id' => $appointment->id,
            'estado_anterior' => $previous,
            'estado_nuevo' => $next,
            'actor_id' => $actorId,
            'ocurrido_at' => now(),
        ]);
    }

    private function appointmentResource(Appointment $appointment, string $viewerRole): array
    {
        return [
            'id' => $appointment->id,
            'status' => $appointment->estado,
            'starts_at' => optional($appointment->inicio_at)->toIso8601String(),
            'ends_at' => optional($appointment->fin_at)->toIso8601String(),
            'checked_in_at' => optional($appointment->check_in_at)->toIso8601String(),
            'specialty' => $appointment->especialidad,
            'reason' => in_array($viewerRole, ['patient', 'nurse', 'doctor', 'admin'], true)
                ? $appointment->motivo_consulta : null,
            'version' => $appointment->version,
            'patient' => $appointment->relationLoaded('patient') && $appointment->patient
                ? ['id' => $appointment->patient->id, 'display_name' => trim($appointment->patient->nombres.' '.$appointment->patient->apellidos)]
                : null,
            'doctor' => $appointment->relationLoaded('doctor') && $appointment->doctor
                ? [
                    'id' => $appointment->doctor->id,
                    'name' => $appointment->doctor->name,
                    'clinic_address' => $appointment->doctor->clinic_address,
                    'clinic_city' => $appointment->doctor->clinic_city,
                    'clinic_latitude' => $appointment->doctor->clinic_latitude,
                    'clinic_longitude' => $appointment->doctor->clinic_longitude,
                    'consultation_mode' => $appointment->doctor->consultation_mode,
                ]
                : null,
            'triage' => in_array($viewerRole, ['patient', 'nurse', 'doctor', 'admin'], true)
                && $appointment->relationLoaded('triage') && $appointment->triage
                ? [
                    'weight_kg' => $appointment->triage->peso_kg,
                    'height_cm' => $appointment->triage->altura_cm,
                    'temperature_c' => $appointment->triage->temperatura_c,
                    'blood_pressure' => [
                        'systolic' => $appointment->triage->presion_sistolica,
                        'diastolic' => $appointment->triage->presion_diastolica,
                    ],
                    'heart_rate' => $appointment->triage->frecuencia_cardiaca,
                    'respiratory_rate' => $appointment->triage->frecuencia_respiratoria,
                    'oxygen_saturation' => $appointment->triage->saturacion_oxigeno,
                    'pain_scale' => $appointment->triage->dolor_escala,
                    'notes' => $appointment->triage->notas,
                ] : null,
            'consultation' => in_array($viewerRole, ['patient', 'doctor', 'admin'], true)
                && $appointment->relationLoaded('consultation') && $appointment->consultation
                ? [
                    'id' => $appointment->consultation->id,
                    'history' => $appointment->consultation->historia_enfermedad,
                    'reason' => $appointment->consultation->motivo,
                    'evaluation' => $appointment->consultation->evaluacion,
                    'diagnosis_code' => $appointment->consultation->diagnostico_cie10,
                    'diagnosis_text' => $appointment->consultation->diagnostico_texto,
                    'secondary_diagnosis_code' => $appointment->consultation->diagnostico_secundario_cie10,
                    'secondary_diagnosis_text' => $appointment->consultation->diagnostico_secundario_texto,
                    'plan' => $appointment->consultation->plan,
                    'treatment_name' => $appointment->consultation->treatment_name,
                    'treatment_instructions' => $appointment->consultation->treatment_instructions,
                    'treatment_starts_on' => $appointment->consultation->treatment_starts_on?->toDateString(),
                    'treatment_ends_on' => $appointment->consultation->treatment_ends_on?->toDateString(),
                    'routine_am' => $appointment->consultation->routine_am,
                    'routine_pm' => $appointment->consultation->routine_pm,
                    'follow_up_on' => $appointment->consultation->follow_up_on?->toDateString(),
                    'prescriptions' => $appointment->consultation->relationLoaded('prescriptions')
                        ? $appointment->consultation->prescriptions->map(fn ($prescription) => [
                            'id' => $prescription->id,
                            'pdf_url' => route('medical.document.pdf', ['type' => 'prescription', 'id' => $prescription->id]),
                        ]) : [],
                    'certificate' => ($appointment->consultation->relationLoaded('certificate') && $appointment->consultation->certificate)
                        ? [
                            'id' => $appointment->consultation->certificate->id,
                            'pdf_url' => route('medical.document.pdf', ['type' => 'certificate', 'id' => $appointment->consultation->certificate->id]),
                        ] : null,
                ] : null,
        ];
    }
}
