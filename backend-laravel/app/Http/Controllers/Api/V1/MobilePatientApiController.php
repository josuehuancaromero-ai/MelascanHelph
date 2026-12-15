<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\AnalizarImagenFacial;
use App\Models\ApiToken;
use App\Models\Evaluacion;
use App\Models\Medical\Appointment;
use App\Models\Medical\AppointmentStateHistory;
use App\Models\Medical\DoctorSchedule;
use App\Models\Medical\Patient;
use App\Models\Medical\PatientEvolutionPhoto;
use App\Models\Perfil;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MobilePatientApiController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $email = strtolower(trim($data['email']));
        if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return response()->json([
                'message' => 'Este correo electrónico ya está registrado en la base de datos.',
            ], 422);
        }

        $user = DB::transaction(function () use ($data, $email) {
            $newUser = new User([
                'name' => trim($data['name']),
                'email' => $email,
                'password' => $data['password'],
            ]);
            $newUser->role = 'patient';
            $newUser->status = 'approved';
            $newUser->save();

            $this->ensureClinicalPatient($newUser, trim($data['name']));

            return $newUser->load('perfil');
        });

        $token = ApiToken::issueFor($user, 'ios-patient');

        return response()->json([
            'token' => $token,
            'data' => $this->formatUser($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($data['email']));
        $user = User::query()->with('perfil')->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Credenciales inválidas. Verifica tu correo y contraseña.',
            ], 401);
        }

        if ($user->role !== 'patient') {
            return response()->json([
                'message' => 'Esta cuenta no corresponde a un paciente.',
            ], 403);
        }

        $token = ApiToken::issueFor($user, 'ios-patient');

        return response()->json([
            'token' => $token,
            'data' => $this->formatUser($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $tokenRecord = $request->attributes->get('api_token_record');
        if ($tokenRecord instanceof ApiToken) {
            $tokenRecord->delete();
        }

        return response()->json(['message' => 'Sesión cerrada correctamente.']);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('perfil');

        return response()->json([
            'data' => $this->formatUser($user),
        ]);
    }

    public function saveProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nombre_completo' => ['required', 'string', 'max:255'],
            'edad' => ['required', 'integer', 'min:1', 'max:120'],
            'donde_nacio' => ['required', 'string', 'max:255'],
            'ubicacion_actual' => ['required', 'string', 'max:255'],
            'plataforma' => ['required', 'string', 'max:255'],
            'color_cabello' => ['required', 'string', 'max:100'],
            'color_piel' => ['required', 'string', 'max:100'],
        ]);

        $user = DB::transaction(function () use ($request, $data) {
            $user = $request->user();
            $user->name = trim($data['nombre_completo']);
            $user->save();

            Perfil::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nombre_completo' => trim($data['nombre_completo']),
                    'edad' => (int) $data['edad'],
                    'donde_nacio' => trim($data['donde_nacio']),
                    'ubicacion_actual' => trim($data['ubicacion_actual']),
                    'plataforma' => trim($data['plataforma']),
                    'color_cabello' => trim($data['color_cabello']),
                    'color_piel' => trim($data['color_piel']),
                ]
            );

            $this->ensureClinicalPatient($user, trim($data['nombre_completo']));

            return $user->fresh('perfil');
        });

        return response()->json([
            'data' => $this->formatUser($user),
        ]);
    }

    public function evaluations(Request $request): JsonResponse
    {
        $user = $request->user()->load('perfil');
        $evaluations = Evaluacion::query()
            ->with('evolutionPhotos')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $evaluations->map(fn (Evaluacion $eval) => $this->formatEvaluation($eval, $user)),
        ]);
    }

    public function storeEvaluation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nombre_paciente' => ['nullable', 'string', 'max:255'],
            'asimetria' => ['required', 'integer', 'in:0,1'],
            'bordes' => ['required', 'integer', 'in:0,1'],
            'color' => ['required', 'integer', 'in:0,1'],
            'diametro' => ['required', 'integer', 'in:0,1'],
            'evolucion' => ['required', 'integer', 'in:0,1'],
            'sintomas_alarma' => ['required', 'integer', 'in:0,1'],
            'antecedentes_familiares' => ['required', 'integer', 'in:0,1'],
            'ubicacion_anatomica' => ['required', 'string', 'max:255'],
            'color_piel' => ['nullable', 'string', 'max:100'],
            'color_cabello' => ['nullable', 'string', 'max:100'],
            'image_base64' => ['nullable', 'string'],
        ]);

        $user = $request->user()->load('perfil');
        $this->ensureClinicalPatient($user, $user->perfil?->nombre_completo ?? $user->name);

        // Cálculo clínico
        $puntajeBase = (float) ($data['asimetria'] + $data['bordes'] + $data['color'] + $data['diametro'] + $data['evolucion']);
        $factorClinico = 0.0;
        if ((int) $data['sintomas_alarma'] === 1) {
            $factorClinico += 0.5;
        }
        if ((int) $data['antecedentes_familiares'] === 1) {
            $factorClinico += 0.5;
        }
        if (in_array($data['ubicacion_anatomica'], ['Cabeza / Cuello', 'Torso / Espalda'], true)) {
            $factorClinico += 0.5;
        }

        $colorPiel = strtolower($data['color_piel'] ?? $user->perfil?->color_piel ?? '');
        $colorCabello = strtolower($data['color_cabello'] ?? $user->perfil?->color_cabello ?? '');
        $factorFototipo = 0.0;

        $esPielMuyClara = str_contains($colorPiel, 'muy clara') || str_contains($colorPiel, 'blanca');
        $esCabelloRubio = str_contains($colorCabello, 'rubio') || str_contains($colorCabello, 'pelirrojo');
        $esPielTriguena = str_contains($colorPiel, 'trigueña') || str_contains($colorPiel, 'intermedia');
        $esCabelloCastano = str_contains($colorCabello, 'castaño') || str_contains($colorCabello, 'marrón');

        if ($esPielMuyClara && $esCabelloRubio) {
            $factorFototipo = 1.5;
        } elseif ($esPielTriguena || $esCabelloCastano) {
            $factorFototipo = 0.5;
        }

        $puntajeTotal = min(5.0, max(1.0, $puntajeBase + $factorClinico + $factorFototipo));
        $nivelRiesgo = 'Bajo';
        if ($puntajeTotal >= 4.0) {
            $nivelRiesgo = 'Alto';
        } elseif ($puntajeTotal >= 2.0) {
            $nivelRiesgo = 'Moderado';
        }

        $imagePath = null;
        if (! empty($data['image_base64'])) {
            $decoded = base64_decode($data['image_base64'], true);
            if ($decoded !== false) {
                $filename = 'evaluaciones/ios_'. $user->id . '_' . now()->format('Ymd_His') . '_' . Str::random(6) . '.jpg';
                Storage::disk('local')->put($filename, $decoded);
                $imagePath = $filename;
            }
        } elseif ($request->hasFile('imagen')) {
            $imagePath = $request->file('imagen')->store('evaluaciones', 'local');
        }

        $evaluacion = Evaluacion::query()->create([
            'user_id' => $user->id,
            'nombre_paciente' => trim($data['nombre_paciente'] ?? '') ?: ($user->perfil?->nombre_completo ?? $user->name),
            'asimetria' => (int) $data['asimetria'],
            'bordes' => (int) $data['bordes'],
            'color' => (int) $data['color'],
            'diametro' => (int) $data['diametro'],
            'evolucion' => (int) $data['evolucion'],
            'sintomas_alarma' => (int) $data['sintomas_alarma'],
            'antecedentes_familiares' => (int) $data['antecedentes_familiares'],
            'ubicacion_anatomica' => $data['ubicacion_anatomica'],
            'puntaje_total' => $puntajeTotal,
            'nivel_riesgo' => $nivelRiesgo,
            'imagen_facial_path' => $imagePath,
            'ia2_status' => $imagePath ? 'pendiente' : 'no_aplica',
        ]);

        if ($imagePath) {
            AnalizarImagenFacial::dispatch($evaluacion->id);
        }

        return response()->json([
            'data' => $this->formatEvaluation($evaluacion->load('evolutionPhotos'), $user),
        ], 201);
    }

    public function seguimientoPdf(Request $request)
    {
        $user = $request->user();
        $evaluaciones = Evaluacion::query()
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'asc')
            ->get();

        $labels = $evaluaciones->map(function ($e) {
            return Carbon::parse($e->created_at)->format('d/m/Y H:i');
        })->toArray();

        $pdf = Pdf::loadView('seguimiento_pdf', [
            'evaluaciones' => $evaluaciones,
            'labels' => $labels,
        ]);

        return $pdf->download('seguimiento_melascan_' . $user->id . '.pdf');
    }

    public function storeEvolutionPhoto(Request $request): JsonResponse
    {
        $data = $request->validate([
            'evaluation_id' => ['required', 'integer', 'exists:evaluaciones,id'],
            'caption' => ['nullable', 'string', 'max:1000'],
            'image_base64' => ['nullable', 'string'],
        ]);

        $user = $request->user()->load('perfil');
        $patient = $this->ensureClinicalPatient($user, $user->perfil?->nombre_completo ?? $user->name);
        $evaluation = Evaluacion::query()->where('id', $data['evaluation_id'])->where('user_id', $user->id)->firstOrFail();

        $filePath = 'evolution-photos/ios_placeholder.jpg';
        if (! empty($data['image_base64'])) {
            $decoded = base64_decode($data['image_base64'], true);
            if ($decoded !== false) {
                $filePath = 'evolution-photos/ios_' . $user->id . '_' . now()->format('Ymd_His') . '_' . Str::random(6) . '.jpg';
                Storage::disk('local')->put($filePath, $decoded);
            }
        }

        $photo = PatientEvolutionPhoto::query()->create([
            'patient_id' => $patient->id,
            'evaluation_id' => $evaluation->id,
            'uploaded_by' => $user->id,
            'file_path' => $filePath,
            'original_name' => basename($filePath),
            'taken_at' => now()->toDateString(),
            'caption' => $data['caption'] ?? null,
        ]);

        return response()->json([
            'data' => [
                'id' => $photo->id,
                'patient_id' => $photo->patient_id,
                'evaluation_id' => $photo->evaluation_id,
                'image_path' => $photo->file_path,
                'lesion_area' => $evaluation->ubicacion_anatomica ?? 'Torso / Espalda',
                'notes' => $photo->caption,
                'recorded_at' => $photo->taken_at?->toDateString() ?? now()->toDateString(),
            ],
        ], 201);
    }

    public function doctors(): JsonResponse
    {
        $doctors = User::query()
            ->where('role', 'doctor')
            ->where('status', 'approved')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'professional_specialty', 'clinic_city', 'consultation_mode']);

        $schedulesByDoctor = DoctorSchedule::query()
            ->where('activo', true)
            ->get()
            ->groupBy('medico_id');

        $data = $doctors->map(function (User $doc) use ($schedulesByDoctor) {
            $docSchedules = $schedulesByDoctor->get($doc->id, collect());
            $specialties = $docSchedules->pluck('especialidad')->filter()->unique()->values()->all();
            if (empty($specialties)) {
                $specialties = [$doc->professional_specialty ?: 'Dermatologia'];
            }

            return [
                'id' => $doc->id,
                'name' => $doc->name,
                'specialty' => $specialties[0],
                'specialties' => $specialties,
                'city' => $doc->clinic_city,
                'modality' => $doc->consultation_mode,
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function appointments(Request $request): JsonResponse
    {
        $patient = Patient::query()->where('user_id', $request->user()->id)->first();
        if (! $patient) {
            return response()->json(['data' => []]);
        }

        $appointments = Appointment::query()
            ->with('doctor')
            ->where('paciente_id', $patient->id)
            ->orderByDesc('inicio_at')
            ->get();

        return response()->json([
            'data' => $appointments->map(fn (Appointment $appt) => [
                'id' => $appt->id,
                'paciente_id' => $appt->paciente_id,
                'medico_id' => $appt->medico_id,
                'medico_nombre' => $appt->doctor?->name ?? 'Especialista',
                'especialidad' => $appt->especialidad,
                'inicio_at' => $appt->inicio_at?->format('Y-m-d H:i') ?? '',
                'fin_at' => $appt->fin_at?->format('Y-m-d H:i'),
                'estado' => $appt->estado,
                'motivo_consulta' => $appt->motivo_consulta,
            ]),
        ]);
    }

    public function storeAppointment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'doctor_id' => ['nullable', 'integer'],
            'doctor_name' => ['nullable', 'string', 'max:255'],
            'specialty' => ['required', 'string', 'max:120'],
            'starts_at' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:4000'],
        ]);

        $user = $request->user()->load('perfil');
        $patient = $this->ensureClinicalPatient($user, $user->perfil?->nombre_completo ?? $user->name);

        $doctor = null;
        if (! empty($data['doctor_id'])) {
            $doctor = User::query()->where('id', $data['doctor_id'])->where('role', 'doctor')->where('status', 'approved')->first();
        }
        if (! $doctor && ! empty($data['doctor_name'])) {
            $doctor = User::query()->where('role', 'doctor')->where('status', 'approved')->where('name', 'like', '%' . trim($data['doctor_name']) . '%')->first();
        }
        if (! $doctor) {
            $doctor = User::query()->where('role', 'doctor')->where('status', 'approved')->first();
        }

        abort_unless($doctor, 422, 'No hay médicos especialistas aprobados disponibles en el sistema.');

        $start = Carbon::parse($data['starts_at'])->second(0);
        $end = $start->copy()->addMinutes(30);

        $schedule = DoctorSchedule::query()
            ->where('medico_id', $doctor->id)
            ->where('dia_semana', $start->isoWeekday())
            ->where('activo', true)
            ->first();

        if (! $schedule) {
            $schedule = DoctorSchedule::query()->create([
                'medico_id' => $doctor->id,
                'especialidad' => $data['specialty'],
                'dia_semana' => $start->isoWeekday(),
                'hora_inicio' => '08:00',
                'hora_fin' => '20:00',
                'duracion_minutos' => 30,
                'vigente_desde' => now()->subMonth()->toDateString(),
                'vigente_hasta' => null,
                'sede' => 'Sede Central',
                'activo' => true,
            ]);
        }

        $appointment = DB::transaction(function () use ($patient, $doctor, $schedule, $data, $start, $end, $user) {
            $appt = Appointment::query()->create([
                'paciente_id' => $patient->id,
                'medico_id' => $doctor->id,
                'horario_medico_id' => $schedule->id,
                'especialidad' => $data['specialty'],
                'inicio_at' => $start,
                'fin_at' => $end,
                'estado' => 'Pendiente',
                'motivo_consulta' => $data['reason'] ?? 'Consulta agendada desde App iOS Melascan',
                'creada_por' => $user->id,
            ]);

            AppointmentStateHistory::query()->create([
                'cita_id' => $appt->id,
                'estado_anterior' => null,
                'estado_nuevo' => 'Pendiente',
                'actor_id' => $user->id,
                'ocurrido_at' => now(),
            ]);

            return $appt->load('doctor');
        });

        return response()->json([
            'data' => [
                'id' => $appointment->id,
                'paciente_id' => $appointment->paciente_id,
                'medico_id' => $appointment->medico_id,
                'medico_nombre' => $appointment->doctor?->name ?? $doctor->name,
                'especialidad' => $appointment->especialidad,
                'inicio_at' => $appointment->inicio_at?->format('Y-m-d H:i') ?? '',
                'fin_at' => $appointment->fin_at?->format('Y-m-d H:i'),
                'estado' => $appointment->estado,
                'motivo_consulta' => $appointment->motivo_consulta,
            ],
        ], 201);
    }

    private function ensureClinicalPatient(User $user, string $fullName): Patient
    {
        $parts = preg_split('/\s+/', trim($fullName), 2) ?: [$fullName];
        $firstName = $parts[0] ?: $user->name;
        $lastName = $parts[1] ?? 'Melascan';

        $patient = Patient::query()->where('user_id', $user->id)->first();
        if ($patient) {
            $patient->update([
                'nombres' => $firstName,
                'apellidos' => $lastName,
                'email' => $user->email,
            ]);
            return $patient;
        }

        return Patient::query()->create([
            'user_id' => $user->id,
            'tipo_documento' => 'CI',
            'numero_documento' => 'IOS-' . $user->id . '-' . substr((string) time(), -5),
            'nombres' => $firstName,
            'apellidos' => $lastName,
            'email' => $user->email,
        ]);
    }

    private function formatUser(User $user): array
    {
        $perfil = $user->perfil;
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'perfil' => $perfil ? [
                'id' => $perfil->id,
                'nombre_completo' => $perfil->nombre_completo,
                'edad' => (int) $perfil->edad,
                'donde_nacio' => $perfil->donde_nacio,
                'ubicacion_actual' => $perfil->ubicacion_actual,
                'plataforma' => $perfil->plataforma,
                'color_cabello' => $perfil->color_cabello,
                'color_piel' => $perfil->color_piel,
                'created_at' => $perfil->created_at?->toIso8601String() ?? now()->toIso8601String(),
            ] : null,
        ];
    }

    private function formatEvaluation(Evaluacion $eval, User $user): array
    {
        $imageBase64 = null;
        if ($eval->imagen_facial_path && Storage::disk('local')->exists($eval->imagen_facial_path)) {
            $imageBase64 = base64_encode(Storage::disk('local')->get($eval->imagen_facial_path));
        }

        return [
            'id' => $eval->id,
            'user_id' => $eval->user_id,
            'nombre_paciente' => $eval->nombre_paciente ?: ($user->perfil?->nombre_completo ?? $user->name),
            'asimetria' => (int) $eval->asimetria,
            'bordes' => (int) $eval->bordes,
            'color' => (int) $eval->color,
            'diametro' => (int) $eval->diametro,
            'evolucion' => (int) $eval->evolucion,
            'sintomas_alarma' => (int) ($eval->sintomas_alarma ?? 0),
            'antecedentes_familiares' => (int) ($eval->antecedentes_familiares ?? 0),
            'ubicacion_anatomica' => $eval->ubicacion_anatomica ?: 'Torso / Espalda',
            'color_piel' => $user->perfil?->color_piel ?? 'Trigueña',
            'color_cabello' => $user->perfil?->color_cabello ?? 'Negro',
            'puntaje_total' => (float) $eval->puntaje_total,
            'nivel_riesgo' => $eval->nivel_riesgo ?: 'Bajo',
            'ia2_status' => $eval->ia2_status ?: 'no_aplica',
            'ia2_resultado' => $eval->ia2_resultado,
            'image_path' => $eval->imagen_facial_path,
            'image_base64' => $imageBase64,
            'created_at' => $eval->created_at?->toIso8601String() ?? now()->toIso8601String(),
            'evolution_photos' => $eval->evolutionPhotos->map(function (PatientEvolutionPhoto $photo) use ($eval) {
                $photoBase64 = null;
                if ($photo->file_path && Storage::disk('local')->exists($photo->file_path)) {
                    $photoBase64 = base64_encode(Storage::disk('local')->get($photo->file_path));
                }
                return [
                    'id' => $photo->id,
                    'patient_id' => $photo->patient_id,
                    'evaluation_id' => $photo->evaluation_id,
                    'image_path' => $photo->file_path,
                    'lesion_area' => $eval->ubicacion_anatomica ?: 'Torso / Espalda',
                    'notes' => $photo->caption,
                    'recorded_at' => $photo->taken_at?->toDateString() ?? now()->toDateString(),
                    'image_base64' => $photoBase64,
                ];
            })->values()->all(),
        ];
    }
}
