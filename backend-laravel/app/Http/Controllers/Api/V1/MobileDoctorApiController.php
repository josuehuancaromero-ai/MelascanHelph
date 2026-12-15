<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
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
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MobileDoctorApiController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($data['email']));
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role', 'doctor')
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Credenciales inválidas o la cuenta no tiene acceso de especialista.',
            ], 401);
        }

        if ($user->status !== 'approved') {
            $msg = $user->status === 'rejected'
                ? 'La solicitud de acceso profesional fue rechazada. Comunícate con la administración.'
                : 'Tu cuenta de especialista está pendiente de aprobación administrativa.';
            return response()->json([
                'message' => $msg,
                'status' => $user->status,
            ], 403);
        }

        $token = ApiToken::issueFor($user, 'ios-doctor');

        return response()->json([
            'token' => $token,
            'data' => $this->formatDoctor($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $tokenRecord = $request->attributes->get('api_token_record');
        if ($tokenRecord instanceof ApiToken) {
            $tokenRecord->delete();
        }

        return response()->json(['message' => 'Sesión profesional cerrada.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->formatDoctor($request->user()),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'medical_license_number' => ['required', 'string', 'max:80'],
            'professional_specialty' => ['required', 'string', 'max:120'],
            'professional_phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $email = strtolower(trim($data['email']));
        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return response()->json([
                'message' => 'Este correo profesional ya está registrado.',
            ], 422);
        }

        if (User::query()->where('medical_license_number', trim($data['medical_license_number']))->exists()) {
            return response()->json([
                'message' => 'Esta matrícula profesional ya está registrada.',
            ], 422);
        }

        $user = new User([
            'name' => trim($data['name']),
            'email' => $email,
            'medical_license_number' => trim($data['medical_license_number']),
            'professional_specialty' => trim($data['professional_specialty']),
            'professional_phone' => isset($data['professional_phone']) ? trim($data['professional_phone']) : null,
            'password' => $data['password'],
            'consultation_mode' => 'presencial',
        ]);
        $user->role = 'doctor';
        $user->status = 'pending';
        $user->save();

        return response()->json([
            'message' => 'Tu solicitud fue recibida. Podrás ingresar al portal cuando un administrador apruebe tu cuenta.',
            'data' => $this->formatDoctor($user),
        ], 201);
    }

    public function applicationStatus(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($data['email']));
        $doctor = User::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('role', 'doctor')
            ->first();

        if (! $doctor) {
            return response()->json([
                'status' => 'not_found',
            ]);
        }

        return response()->json([
            'status' => $doctor->status ?: 'pending',
            'name' => $doctor->name,
            'email' => $doctor->email,
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $doctor = $request->user();
        $data = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $query = Appointment::query()
            ->with(['patient', 'doctor', 'triage', 'consultation.prescriptions.items', 'consultation.orders.items', 'consultation.certificate'])
            ->where('medico_id', $doctor->id)
            ->orderBy('inicio_at');

        if (! empty($data['date'])) {
            $query->whereDate('inicio_at', $data['date']);
        }

        $appointments = $query->get();
        $waiting = $appointments->where('estado', 'EsperandoDoctor');
        $callable = $appointments->whereIn('estado', ['Pendiente', 'EsperandoDoctor']);
        $next = $callable->first();

        return response()->json([
            'data' => [
                'stats' => [
                    'attended' => $appointments->where('estado', 'Finalizada')->count(),
                    'waiting' => $waiting->count(),
                    'pending' => $appointments->where('estado', 'Pendiente')->count(),
                    'next_patient' => $next ? trim(($next->patient?->nombres ?? '') . ' ' . ($next->patient?->apellidos ?? '')) : null,
                    'next_time' => $next?->inicio_at?->format('H:i'),
                ],
                'appointments' => $appointments->map(fn (Appointment $appt) => $this->formatAppointment($appt))->values(),
            ],
        ]);
    }

    public function callPatient(Request $request, int $id): JsonResponse
    {
        $doctor = $request->user();

        $appointment = DB::transaction(function () use ($id, $doctor) {
            $appt = Appointment::query()->with(['patient', 'triage', 'consultation'])->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $appt->medico_id === (int) $doctor->id, 403, 'Esta cita pertenece a otro especialista.');

            $oldState = $appt->estado;
            $appt->estado = 'EnConsulta';
            if (! $appt->check_in_at) {
                $appt->check_in_at = now();
            }
            $appt->save();

            Triage::query()->firstOrCreate(
                ['cita_id' => $appt->id],
                [
                    'enfermero_id' => $doctor->id,
                    'modificado_por' => $doctor->id,
                    'iniciado_at' => now(),
                ]
            );

            Consultation::query()->firstOrCreate(
                ['cita_id' => $appt->id],
                [
                    'medico_id' => $doctor->id,
                    'triaje_id' => $appt->triage?->id,
                    'motivo' => $appt->motivo_consulta,
                    'evaluacion' => '',
                    'diagnostico_texto' => '',
                    'iniciada_at' => now(),
                ]
            );

            AppointmentStateHistory::query()->create([
                'cita_id' => $appt->id,
                'estado_anterior' => $oldState,
                'estado_nuevo' => 'EnConsulta',
                'actor_id' => $doctor->id,
                'ocurrido_at' => now(),
            ]);

            return $appt->fresh(['patient', 'doctor', 'triage', 'consultation.prescriptions.items', 'consultation.orders.items', 'consultation.certificate']);
        });

        return response()->json([
            'data' => $this->formatAppointment($appointment),
        ]);
    }

    public function updateTriage(Request $request, int $id): JsonResponse
    {
        $doctor = $request->user();
        $data = $request->validate([
            'peso_kg' => ['nullable', 'numeric'],
            'altura_cm' => ['nullable', 'numeric'],
            'temperatura_c' => ['nullable', 'numeric'],
            'frecuencia_cardiaca' => ['nullable', 'integer'],
            'frecuencia_respiratoria' => ['nullable', 'integer'],
            'dolor_escala' => ['nullable', 'integer'],
            'presion_sistolica' => ['nullable', 'integer'],
            'presion_diastolica' => ['nullable', 'integer'],
            'saturacion_oxigeno' => ['nullable', 'numeric'],
            'notas' => ['nullable', 'string'],
        ]);

        $appointment = Appointment::query()->findOrFail($id);
        abort_unless((int) $appointment->medico_id === (int) $doctor->id, 403, 'Esta cita pertenece a otro especialista.');

        $triage = Triage::query()->firstOrCreate(
            ['cita_id' => $appointment->id],
            [
                'enfermero_id' => $doctor->id,
                'modificado_por' => $doctor->id,
                'iniciado_at' => now(),
            ]
        );

        $triage->fill($data);
        $triage->modificado_por = $doctor->id;
        $triage->finalizado_at = $triage->finalizado_at ?? now();
        $triage->save();

        return response()->json([
            'data' => $this->formatAppointment($appointment->fresh(['patient', 'doctor', 'triage', 'consultation.prescriptions.items', 'consultation.orders.items', 'consultation.certificate'])),
        ]);
    }

    public function saveConsultation(Request $request, int $id): JsonResponse
    {
        $doctor = $request->user();
        $data = $request->validate([
            'motivo' => ['nullable', 'string'],
            'historia_enfermedad' => ['nullable', 'string'],
            'evaluacion' => ['required', 'string'],
            'diagnostico_cie10' => ['nullable', 'string', 'max:10'],
            'diagnostico_texto' => ['required', 'string'],
            'diagnostico_secundario_cie10' => ['nullable', 'string', 'max:10'],
            'diagnostico_secundario_texto' => ['nullable', 'string'],
            'plan' => ['nullable', 'string'],
            'treatment_name' => ['nullable', 'string', 'max:180'],
            'treatment_instructions' => ['nullable', 'string', 'max:4000'],
            'treatment_starts_on' => ['nullable', 'date'],
            'treatment_ends_on' => ['nullable', 'date'],
            'follow_up_on' => ['nullable', 'date'],
            'routine_am' => ['nullable', 'boolean'],
            'routine_pm' => ['nullable', 'boolean'],
            'finalize' => ['nullable', 'boolean'],
        ]);

        $appointment = DB::transaction(function () use ($id, $doctor, $data) {
            $appt = Appointment::query()->with('triage')->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $appt->medico_id === (int) $doctor->id, 403, 'Esta cita pertenece a otro especialista.');

            $consultation = Consultation::query()->firstOrCreate(
                ['cita_id' => $appt->id],
                [
                    'medico_id' => $doctor->id,
                    'triaje_id' => $appt->triage?->id,
                    'iniciada_at' => now(),
                    'evaluacion' => $data['evaluacion'],
                    'diagnostico_texto' => $data['diagnostico_texto'],
                ]
            );

            $consultation->fill([
                'motivo' => $data['motivo'] ?? $appt->motivo_consulta,
                'historia_enfermedad' => $data['historia_enfermedad'] ?? null,
                'evaluacion' => $data['evaluacion'],
                'diagnostico_cie10' => $data['diagnostico_cie10'] ?? null,
                'diagnostico_texto' => $data['diagnostico_texto'],
                'diagnostico_secundario_cie10' => $data['diagnostico_secundario_cie10'] ?? null,
                'diagnostico_secundario_texto' => $data['diagnostico_secundario_texto'] ?? null,
                'plan' => $data['plan'] ?? null,
                'treatment_name' => $data['treatment_name'] ?? null,
                'treatment_instructions' => $data['treatment_instructions'] ?? null,
                'treatment_starts_on' => $data['treatment_starts_on'] ?? null,
                'treatment_ends_on' => $data['treatment_ends_on'] ?? null,
                'follow_up_on' => $data['follow_up_on'] ?? null,
                'routine_am' => (bool) ($data['routine_am'] ?? false),
                'routine_pm' => (bool) ($data['routine_pm'] ?? false),
            ]);

            if (! empty($data['finalize'])) {
                $consultation->finalizada_at = now();
                $oldState = $appt->estado;
                $appt->estado = 'Finalizada';
                $appt->save();

                AppointmentStateHistory::query()->create([
                    'cita_id' => $appt->id,
                    'estado_anterior' => $oldState,
                    'estado_nuevo' => 'Finalizada',
                    'actor_id' => $doctor->id,
                    'ocurrido_at' => now(),
                ]);
            }

            $consultation->save();

            return $appt->fresh(['patient', 'doctor', 'triage', 'consultation.prescriptions.items', 'consultation.orders.items', 'consultation.certificate']);
        });

        return response()->json([
            'data' => $this->formatAppointment($appointment),
        ]);
    }

    public function storePrescription(Request $request, int $id): JsonResponse
    {
        $doctor = $request->user();
        $data = $request->validate([
            'medicamento' => ['required', 'string', 'max:180'],
            'concentracion' => ['nullable', 'string', 'max:120'],
            'dosis' => ['required', 'string', 'max:120'],
            'via' => ['nullable', 'string', 'max:80'],
            'frecuencia' => ['required', 'string', 'max:120'],
            'duracion' => ['required', 'string', 'max:120'],
            'indicaciones' => ['nullable', 'string', 'max:2000'],
        ]);

        $appointment = Appointment::query()->findOrFail($id);
        abort_unless((int) $appointment->medico_id === (int) $doctor->id, 403, 'Esta cita pertenece a otro especialista.');

        $consultation = Consultation::query()->firstOrCreate(
            ['cita_id' => $appointment->id],
            [
                'medico_id' => $doctor->id,
                'evaluacion' => 'En curso',
                'diagnostico_texto' => 'En curso',
                'iniciada_at' => now(),
            ]
        );

        $prescription = Prescription::query()->create([
            'consulta_id' => $consultation->id,
            'prescriptor_id' => $doctor->id,
            'indicaciones' => $data['indicaciones'] ?? null,
            'emitida_at' => now(),
        ]);

        $prescription->items()->create([
            'medicamento' => $data['medicamento'],
            'concentracion' => $data['concentracion'] ?? null,
            'forma_farmaceutica' => null,
            'dosis' => $data['dosis'],
            'via' => $data['via'] ?? 'Oral',
            'frecuencia' => $data['frecuencia'],
            'duracion' => $data['duracion'],
            'indicaciones' => $data['indicaciones'] ?? null,
        ]);

        return response()->json([
            'data' => $this->formatAppointment($appointment->fresh(['patient', 'doctor', 'triage', 'consultation.prescriptions.items', 'consultation.orders.items', 'consultation.certificate'])),
        ], 201);
    }

    public function storeOrder(Request $request, int $id): JsonResponse
    {
        $doctor = $request->user();
        $data = $request->validate([
            'tipo' => ['required', 'in:Laboratorio,Imagen'],
            'nombre' => ['required', 'string', 'max:180'],
            'indicacion_clinica' => ['nullable', 'string', 'max:2000'],
        ]);

        $appointment = Appointment::query()->findOrFail($id);
        abort_unless((int) $appointment->medico_id === (int) $doctor->id, 403, 'Esta cita pertenece a otro especialista.');

        $consultation = Consultation::query()->firstOrCreate(
            ['cita_id' => $appointment->id],
            [
                'medico_id' => $doctor->id,
                'evaluacion' => 'En curso',
                'diagnostico_texto' => 'En curso',
                'iniciada_at' => now(),
            ]
        );

        $order = LabOrder::query()->create([
            'consulta_id' => $consultation->id,
            'medico_id' => $doctor->id,
            'tipo' => $data['tipo'],
            'indicacion_clinica' => $data['indicacion_clinica'] ?? null,
            'emitida_at' => now(),
        ]);

        $order->items()->create([
            'nombre' => $data['nombre'],
            'indicaciones' => $data['indicacion_clinica'] ?? null,
        ]);

        return response()->json([
            'data' => $this->formatAppointment($appointment->fresh(['patient', 'doctor', 'triage', 'consultation.prescriptions.items', 'consultation.orders.items', 'consultation.certificate'])),
        ], 201);
    }

    public function storeCertificate(Request $request, int $id): JsonResponse
    {
        $doctor = $request->user();
        $data = $request->validate([
            'tipo' => ['required', 'string', 'max:40'],
            'desde' => ['required', 'date'],
            'dias_autorizados' => ['required', 'integer', 'min:1', 'max:365'],
            'observaciones' => ['nullable', 'string', 'max:4000'],
        ]);

        $appointment = Appointment::query()->findOrFail($id);
        abort_unless((int) $appointment->medico_id === (int) $doctor->id, 403, 'Esta cita pertenece a otro especialista.');

        $consultation = Consultation::query()->firstOrCreate(
            ['cita_id' => $appointment->id],
            [
                'medico_id' => $doctor->id,
                'evaluacion' => 'En curso',
                'diagnostico_texto' => 'En curso',
                'iniciada_at' => now(),
            ]
        );

        $hasta = Carbon::parse($data['desde'])->addDays((int) $data['dias_autorizados'] - 1)->toDateString();

        MedicalCertificate::query()->updateOrCreate(
            ['consulta_id' => $consultation->id],
            [
                'medico_id' => $doctor->id,
                'tipo' => $data['tipo'],
                'desde' => $data['desde'],
                'hasta' => $hasta,
                'dias_autorizados' => (int) $data['dias_autorizados'],
                'observaciones' => $data['observaciones'] ?? null,
                'numero' => 'CERT-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6)),
                'emitido_at' => now(),
            ]
        );

        return response()->json([
            'data' => $this->formatAppointment($appointment->fresh(['patient', 'doctor', 'triage', 'consultation.prescriptions.items', 'consultation.orders.items', 'consultation.certificate'])),
        ], 201);
    }

    public function documentPdf(Request $request, string $type, int $id)
    {
        $doctor = $request->user();
        if ($type === 'prescription') {
            $prescription = Prescription::query()->with(['items', 'consultation.appointment.patient', 'prescriptor'])->findOrFail($id);
            abort_unless((int) $prescription->prescriptor_id === (int) $doctor->id, 403);
            $pdf = Pdf::loadView('medical.documents.prescription', [
                'prescription' => $prescription,
                'patient' => $prescription->consultation?->appointment?->patient,
                'doctor' => $prescription->prescriptor,
            ]);
            return $pdf->download("receta_{$prescription->id}.pdf");
        }

        if ($type === 'certificate') {
            $certificate = MedicalCertificate::query()->with(['consultation.appointment.patient', 'doctor'])->findOrFail($id);
            abort_unless((int) $certificate->medico_id === (int) $doctor->id, 403);
            $pdf = Pdf::loadView('medical.documents.certificate', [
                'certificate' => $certificate,
                'patient' => $certificate->consultation?->appointment?->patient,
                'doctor' => $certificate->doctor,
            ]);
            return $pdf->download("certificado_{$certificate->numero}.pdf");
        }

        abort(404);
    }

    public function patients(Request $request): JsonResponse
    {
        $doctor = $request->user();
        $q = trim((string) $request->input('q', ''));

        $patients = Patient::query()
            ->whereHas('appointments', fn (Builder $apptQuery) => $apptQuery->where('medico_id', $doctor->id))
            ->when($q !== '', function (Builder $query) use ($q) {
                $query->where(function (Builder $sub) use ($q) {
                    $sub->where('nombres', 'like', "%{$q}%")
                        ->orWhere('apellidos', 'like', "%{$q}%")
                        ->orWhere('numero_documento', 'like', "%{$q}%")
                        ->orWhere('id', $q);
                });
            })
            ->orderByDesc('updated_at')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => $patients->map(fn (Patient $p) => [
                'id' => $p->id,
                'user_id' => $p->user_id,
                'display_name' => trim($p->nombres . ' ' . $p->apellidos),
                'document' => $p->numero_documento,
                'birth_date' => $p->fecha_nacimiento?->toDateString(),
                'phone' => $p->telefono,
                'email' => $p->email,
                'allergies' => $p->alergias,
                'background' => $p->antecedentes_relevantes,
            ]),
        ]);
    }

    public function patientHistory(Request $request, int $patientId): JsonResponse
    {
        $doctor = $request->user();
        $patient = Patient::query()->findOrFail($patientId);

        abort_unless(
            $this->doctorHasAssignedPatient((int) $doctor->id, (int) $patient->id),
            403,
            'Privacidad clínica: solo puedes consultar expedientes de pacientes que tengan citas contigo.'
        );
        $evaluations = $patient->user_id
            ? Evaluacion::query()->with('evolutionPhotos')->where('user_id', $patient->user_id)->orderByDesc('created_at')->get()
            : collect();

        $consultations = Consultation::query()
            ->with(['appointment.doctor', 'appointment.triage', 'prescriptions.items', 'orders.items', 'certificate'])
            ->whereHas('appointment', fn (Builder $q) => $q->where('paciente_id', $patient->id)->where('medico_id', $doctor->id))
            ->orderByDesc('iniciada_at')
            ->get();

        $attachments = DB::table('medical_attachments')
            ->where('patient_id', $patient->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($att) => [
                'id' => $att->id,
                'patient_id' => $att->patient_id,
                'category' => $att->category,
                'fileName' => $att->original_name,
                'uploadedAt' => Carbon::parse($att->created_at)->format('Y-m-d'),
            ])->values();

        return response()->json([
            'data' => [
                'patient' => [
                    'id' => $patient->id,
                    'user_id' => $patient->user_id,
                    'display_name' => trim($patient->nombres . ' ' . $patient->apellidos),
                    'document' => $patient->numero_documento,
                    'birth_date' => $patient->fecha_nacimiento?->toDateString(),
                    'phone' => $patient->telefono,
                    'email' => $patient->email,
                    'allergies' => $patient->alergias,
                    'background' => $patient->antecedentes_relevantes,
                ],
                'evaluations' => $evaluations->map(function (Evaluacion $ev) {
                    $imgBase64 = null;
                    if ($ev->imagen_facial_path && Storage::disk('local')->exists($ev->imagen_facial_path)) {
                        $imgBase64 = base64_encode(Storage::disk('local')->get($ev->imagen_facial_path));
                    }
                    return [
                        'id' => $ev->id,
                        'date' => $ev->created_at?->format('Y-m-d H:i') ?? '',
                        'location' => $ev->ubicacion_anatomica ?: 'Torso / Espalda',
                        'score' => (float) $ev->puntaje_total,
                        'risk_level' => $ev->nivel_riesgo ?: 'Bajo',
                        'asymmetry' => (int) $ev->asimetria,
                        'irregular_borders' => (int) $ev->bordes,
                        'multiple_colors' => (int) $ev->color,
                        'diameter' => (int) $ev->diametro,
                        'evolution' => (int) $ev->evolucion,
                        'warning_symptoms' => (int) ($ev->sintomas_alarma ?? 0),
                        'family_history' => (int) ($ev->antecedentes_familiares ?? 0),
                        'ai_status' => $ev->ia2_status ?: 'no_aplica',
                        'image_base64' => $imgBase64,
                        'evolution_photos' => $ev->evolutionPhotos->map(function (PatientEvolutionPhoto $photo) {
                            $pB64 = null;
                            if ($photo->file_path && Storage::disk('local')->exists($photo->file_path)) {
                                $pB64 = base64_encode(Storage::disk('local')->get($photo->file_path));
                            }
                            return [
                                'id' => $photo->id,
                                'taken_at' => $photo->taken_at?->toDateString() ?? '',
                                'caption' => $photo->caption,
                                'image_base64' => $pB64,
                            ];
                        })->values(),
                    ];
                })->values(),
                'timeline' => $consultations->map(fn (Consultation $c) => [
                    'id' => $c->id,
                    'date' => $c->iniciada_at?->format('Y-m-d H:i') ?? '',
                    'doctor' => $c->appointment?->doctor?->name ?? 'Especialista',
                    'specialty' => $c->appointment?->especialidad ?? 'Dermatología',
                    'diagnosis_code' => $c->diagnostico_cie10,
                    'diagnosis' => $c->diagnostico_texto ?? '',
                    'secondary_diagnosis_code' => $c->diagnostico_secundario_cie10,
                    'secondary_diagnosis' => $c->diagnostico_secundario_texto,
                    'evaluation' => $c->evaluacion ?? '',
                    'plan' => $c->plan,
                    'treatment_name' => $c->treatment_name,
                    'treatment_instructions' => $c->treatment_instructions,
                    'follow_up_on' => $c->follow_up_on?->toDateString(),
                    'prescriptions' => $c->prescriptions->flatMap(fn (Prescription $p) => $p->items->map(fn ($item) => [
                        'id' => $item->id,
                        'medicamento' => $item->medicamento,
                        'concentracion' => $item->concentracion,
                        'dosis' => $item->dosis,
                        'via' => $item->via,
                        'frecuencia' => $item->frecuencia,
                        'duracion' => $item->duracion,
                    ]))->values(),
                    'orders' => $c->orders->map(fn (LabOrder $o) => [
                        'id' => $o->id,
                        'tipo' => $o->tipo,
                        'indicacion_clinica' => $o->indicacion_clinica,
                        'items' => $o->items->pluck('nombre')->all(),
                    ])->values(),
                    'certificate' => $c->certificate ? [
                        'id' => $c->certificate->id,
                        'tipo' => $c->certificate->tipo,
                        'numero' => $c->certificate->numero,
                        'desde' => $c->certificate->desde?->toDateString(),
                        'hasta' => $c->certificate->hasta?->toDateString(),
                        'dias_autorizados' => $c->certificate->dias_autorizados,
                        'observaciones' => $c->certificate->observaciones,
                    ] : null,
                ])->values(),
                'attachments' => $attachments,
            ],
        ]);
    }

    public function storeAttachment(Request $request, int $patientId): JsonResponse
    {
        $doctor = $request->user();
        $patient = Patient::query()->findOrFail($patientId);

        abort_unless(
            $this->doctorHasAssignedPatient((int) $doctor->id, (int) $patient->id),
            403,
            'Privacidad clínica: no puedes adjuntar documentos a un paciente que no tiene citas contigo.'
        );

        $data = $request->validate([
            'category' => ['required', 'in:Laboratorio,Imagen,Otro'],
            'file_name' => ['required', 'string', 'max:255'],
            'file_base64' => ['required', 'string'],
            'mime_type' => ['nullable', 'string', 'max:120'],
        ]);

        $decoded = base64_decode($data['file_base64'], true);
        abort_unless($decoded !== false && strlen($decoded) <= 10 * 1024 * 1024, 422, 'El archivo es inválido o supera los 10 MB.');

        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($data['file_name']));
        $storagePath = "medical-attachments/patient_{$patient->id}/" . now()->format('Ymd_His') . '_' . Str::random(6) . '_' . $safeName;
        Storage::disk('local')->put($storagePath, $decoded);

        $attId = DB::table('medical_attachments')->insertGetId([
            'patient_id' => $patient->id,
            'uploaded_by' => $doctor->id,
            'category' => $data['category'],
            'original_name' => $data['file_name'],
            'file_path' => $storagePath,
            'mime_type' => $data['mime_type'] ?? 'application/octet-stream',
            'size_bytes' => strlen($decoded),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'data' => [
                'id' => $attId,
                'patient_id' => $patient->id,
                'category' => $data['category'],
                'fileName' => $data['file_name'],
                'uploadedAt' => now()->format('Y-m-d'),
            ],
        ], 201);
    }

    public function schedules(Request $request): JsonResponse
    {
        $doctorId = $request->user()->id;
        $schedules = DoctorSchedule::query()
            ->where('medico_id', $doctorId)
            ->where('activo', true)
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->get();

        $absences = DB::table('doctor_absences')
            ->where('doctor_id', $doctorId)
            ->orderByDesc('starts_on')
            ->get();

        return response()->json([
            'data' => [
                'schedules' => $schedules,
                'absences' => $absences,
            ],
        ]);
    }

    public function storeSchedule(Request $request): JsonResponse
    {
        $doctorId = $request->user()->id;
        $data = $request->validate([
            'specialty' => ['required', 'string', 'max:120'],
            'weekdays' => ['required', 'array', 'min:1'],
            'weekdays.*' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'string'],
            'end_time' => ['required', 'string'],
            'duration_minutes' => ['required', 'integer', 'between:5,240'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['nullable', 'date'],
            'site' => ['nullable', 'string', 'max:120'],
        ]);

        $created = [];
        foreach (array_unique($data['weekdays']) as $weekday) {
            $created[] = DoctorSchedule::query()->create([
                'medico_id' => $doctorId,
                'especialidad' => $data['specialty'],
                'dia_semana' => (int) $weekday,
                'hora_inicio' => $data['start_time'],
                'hora_fin' => $data['end_time'],
                'duracion_minutos' => (int) $data['duration_minutes'],
                'vigente_desde' => $data['valid_from'],
                'vigente_hasta' => $data['valid_until'] ?? null,
                'sede' => $data['site'] ?? 'Consultorio Principal',
                'activo' => true,
            ]);
        }

        return response()->json(['data' => $created], 201);
    }

    public function deactivateSchedule(Request $request, int $scheduleId): JsonResponse
    {
        $schedule = DoctorSchedule::query()->findOrFail($scheduleId);
        abort_unless((int) $schedule->medico_id === (int) $request->user()->id, 403);
        $schedule->activo = false;
        $schedule->save();

        return response()->json(['data' => $schedule]);
    }

    public function storeAbsence(Request $request): JsonResponse
    {
        $doctorId = $request->user()->id;
        $data = $request->validate([
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:160'],
        ]);

        $id = DB::table('doctor_absences')->insertGetId([
            'doctor_id' => $doctorId,
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'reason' => $data['reason'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'data' => DB::table('doctor_absences')->where('id', $id)->first(),
        ], 201);
    }

    public function reports(Request $request): JsonResponse
    {
        $doctorId = $request->user()->id;
        $from = $request->input('from');
        $to = $request->input('to');

        $query = Appointment::query()
            ->with(['patient', 'consultation'])
            ->where('medico_id', $doctorId)
            ->orderByDesc('inicio_at');

        if ($from) {
            $query->whereDate('inicio_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('inicio_at', '<=', $to);
        }

        $appointments = $query->limit(100)->get();

        return response()->json([
            'data' => $appointments->map(fn (Appointment $appt) => $this->formatAppointment($appt))->values(),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'professional_specialty' => ['nullable', 'string', 'max:120'],
            'medical_license_number' => ['nullable', 'string', 'max:80'],
            'professional_phone' => ['nullable', 'string', 'max:30'],
            'clinic_city' => ['nullable', 'string', 'max:120'],
            'clinic_address' => ['nullable', 'string', 'max:255'],
            'consultation_mode' => ['nullable', 'in:presencial,virtual,ambas'],
            'clinic_latitude' => ['nullable', 'numeric'],
            'clinic_longitude' => ['nullable', 'numeric'],
        ]);

        $user->fill($data);
        $user->save();

        return response()->json([
            'data' => $this->formatDoctor($user),
        ]);
    }

    private function doctorHasAssignedPatient(int $doctorId, int $patientId): bool
    {
        return Appointment::query()
            ->where('medico_id', $doctorId)
            ->where('paciente_id', $patientId)
            ->exists();
    }

    private function formatDoctor(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'medical_license_number' => $user->medical_license_number ?: 'CMP',
            'professional_specialty' => $user->professional_specialty ?: 'Dermatología',
            'professional_phone' => $user->professional_phone,
            'clinic_city' => $user->clinic_city,
            'clinic_address' => $user->clinic_address,
            'consultation_mode' => $user->consultation_mode ?: 'presencial',
            'clinic_latitude' => $user->clinic_latitude,
            'clinic_longitude' => $user->clinic_longitude,
        ];
    }

    private function formatAppointment(Appointment $appt): array
    {
        $triage = $appt->triage;
        $consult = $appt->consultation;

        return [
            'id' => $appt->id,
            'patient_id' => $appt->paciente_id,
            'patient_user_id' => $appt->patient?->user_id,
            'patient_name' => trim(($appt->patient?->nombres ?? '') . ' ' . ($appt->patient?->apellidos ?? '')) ?: 'Paciente',
            'patient_document' => $appt->patient?->numero_documento ?? 'S/D',
            'doctor_id' => $appt->medico_id,
            'specialty' => $appt->especialidad,
            'starts_at' => $appt->inicio_at?->format('Y-m-d H:i') ?? '',
            'time_only' => $appt->inicio_at?->format('H:i') ?? '',
            'date_only' => $appt->inicio_at?->format('Y-m-d') ?? '',
            'status' => $appt->estado,
            'reason' => $appt->motivo_consulta,
            'triage' => $triage ? [
                'peso_kg' => $triage->peso_kg ? (float) $triage->peso_kg : null,
                'altura_cm' => $triage->altura_cm ? (float) $triage->altura_cm : null,
                'temperatura_c' => $triage->temperatura_c ? (float) $triage->temperatura_c : null,
                'frecuencia_cardiaca' => $triage->frecuencia_cardiaca,
                'frecuencia_respiratoria' => $triage->frecuencia_respiratoria,
                'dolor_escala' => $triage->dolor_escala,
                'presion_sistolica' => $triage->presion_sistolica,
                'presion_diastolica' => $triage->presion_diastolica,
                'saturacion_oxigeno' => $triage->saturacion_oxigeno ? (float) $triage->saturacion_oxigeno : null,
                'notas' => $triage->notas,
            ] : null,
            'consultation' => $consult ? [
                'id' => $consult->id,
                'motivo' => $consult->motivo ?? '',
                'historia_enfermedad' => $consult->historia_enfermedad ?? '',
                'evaluacion' => $consult->evaluacion ?? '',
                'diagnostico_cie10' => $consult->diagnostico_cie10 ?? '',
                'diagnostico_texto' => $consult->diagnostico_texto ?? '',
                'diagnostico_secundario_cie10' => $consult->diagnostico_secundario_cie10 ?? '',
                'diagnostico_secundario_texto' => $consult->diagnostico_secundario_texto ?? '',
                'plan' => $consult->plan ?? '',
                'treatment_name' => $consult->treatment_name ?? '',
                'treatment_instructions' => $consult->treatment_instructions ?? '',
                'treatment_starts_on' => $consult->treatment_starts_on?->toDateString() ?? '',
                'treatment_ends_on' => $consult->treatment_ends_on?->toDateString() ?? '',
                'follow_up_on' => $consult->follow_up_on?->toDateString() ?? '',
                'routine_am' => (bool) $consult->routine_am,
                'routine_pm' => (bool) $consult->routine_pm,
            ] : null,
            'prescriptions' => $consult ? $consult->prescriptions->flatMap(fn (Prescription $p) => $p->items->map(fn ($item) => [
                'id' => $item->id,
                'medicamento' => $item->medicamento,
                'concentracion' => $item->concentracion,
                'dosis' => $item->dosis,
                'via' => $item->via,
                'frecuencia' => $item->frecuencia,
                'duracion' => $item->duracion,
            ]))->values()->all() : [],
            'orders' => $consult ? $consult->orders->map(fn (LabOrder $o) => [
                'id' => $o->id,
                'tipo' => $o->tipo,
                'indicacion_clinica' => $o->indicacion_clinica,
                'items' => $o->items->pluck('nombre')->all(),
            ])->values()->all() : [],
            'certificate' => ($consult && $consult->certificate) ? [
                'id' => $consult->certificate->id,
                'tipo' => $consult->certificate->tipo,
                'numero' => $consult->certificate->numero,
                'desde' => $consult->certificate->desde?->toDateString(),
                'hasta' => $consult->certificate->hasta?->toDateString(),
                'dias_autorizados' => $consult->certificate->dias_autorizados,
                'observaciones' => $consult->certificate->observaciones,
            ] : null,
        ];
    }
}
