<?php

namespace Tests\Feature;

use App\Models\Evaluacion;
use App\Models\Medical\Appointment;
use App\Models\Medical\DoctorSchedule;
use App\Models\Medical\MedicalCertificate;
use App\Models\Medical\Patient;
use App\Models\Medical\PatientEvolutionPhoto;
use App\Models\Medical\Prescription;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DemoConsultationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MedicalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-10-05 08:00:00'));
    }

    public function test_patient_can_book_a_slot_but_a_second_booking_cannot_overlap(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $firstPatient = User::factory()->create()->fresh();
        $this->assertSame('patient', $firstPatient->fresh()->role);
        $schedule = $this->createSchedule($doctor);

        $payload = [
            'doctor_id' => $doctor->id,
            'schedule_id' => $schedule->id,
            'starts_at' => '2026-10-05T10:00:00-04:00',
            'reason' => 'Consulta de control',
            'patient' => [
                'document_type' => 'CI',
                'document_number' => '1001',
                'first_name' => 'Rosa',
                'last_name' => 'Alvarez',
            ],
        ];

        $invalidSlot = $payload;
        $invalidSlot['starts_at'] = '2026-10-05T10:15:00-04:00';
        $this->actingAs($firstPatient)
            ->getJson('/api/v1/medical/specialties')
            ->assertOk();

        $this->actingAs($firstPatient)
            ->postJson('/api/v1/medical/appointments', $invalidSlot)
            ->assertStatus(422);

        $this->actingAs($firstPatient)
            ->postJson('/api/v1/medical/appointments', $payload)
            ->assertCreated()
            ->assertJsonPath('data.status', 'Pendiente');

        $secondPatient = User::factory()->create()->fresh();
        $this->actingAs($secondPatient)
            ->postJson('/api/v1/medical/appointments', $payload)
            ->assertStatus(409);

        $this->assertDatabaseCount('citas', 1);
        $this->assertDatabaseHas('historial_estados_cita', [
            'estado_anterior' => null,
            'estado_nuevo' => 'Pendiente',
        ]);
    }

    public function test_booking_shows_a_clear_message_when_birth_date_is_not_before_today(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $patient = User::factory()->create();
        $schedule = $this->createSchedule($doctor);

        $this->actingAs($patient)
            ->postJson('/api/v1/medical/appointments', [
                'doctor_id' => $doctor->id,
                'schedule_id' => $schedule->id,
                'starts_at' => '2026-10-05T10:00:00-04:00',
                'patient' => [
                    'document_type' => 'CI',
                    'document_number' => 'DOB-VALIDATION-001',
                    'first_name' => 'Paciente',
                    'last_name' => 'Prueba',
                    'birth_date' => '2026-10-05',
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('patient.birth_date')
            ->assertJsonFragment([
                'patient.birth_date' => ['La fecha de nacimiento debe ser anterior a hoy.'],
            ]);
    }

    public function test_doctor_can_save_availability_for_multiple_weekdays_at_once(): void
    {
        $doctor = $this->createUserWithRole('doctor');

        $payload = [
            'specialty' => 'Dermatología',
            'weekdays' => [1, 3, 5],
            'start_time' => '09:00',
            'end_time' => '11:00',
            'duration_minutes' => 30,
            'valid_from' => '2026-10-05',
            'site' => 'Consultorio central',
        ];

        $this->actingAs($doctor)
            ->postJson('/api/v1/medical/schedules', $payload)
            ->assertCreated()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.dia_semana', 1)
            ->assertJsonPath('data.1.dia_semana', 3)
            ->assertJsonPath('data.2.dia_semana', 5);

        $this->assertDatabaseCount('horarios_medicos', 3);

        $this->postJson('/api/v1/medical/schedules', $payload)
            ->assertCreated()
            ->assertJsonCount(3, 'data');
        $this->assertDatabaseCount('horarios_medicos', 3);

        $this->getJson('/api/v1/medical/availability?doctor_id='.$doctor->id.'&specialty='.urlencode('Dermatología').'&date=2026-10-07')
            ->assertOk()
            ->assertJsonCount(4, 'data');
    }

    public function test_schedule_creation_rejects_empty_or_duplicate_weekday_selections(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $payload = [
            'specialty' => 'Dermatología',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'duration_minutes' => 30,
            'valid_from' => '2026-10-05',
        ];

        $this->actingAs($doctor)
            ->postJson('/api/v1/medical/schedules', $payload + ['weekdays' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('weekdays');

        $this->postJson('/api/v1/medical/schedules', $payload + ['weekdays' => [1, 1]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['weekdays.0', 'weekdays.1']);

        $this->assertDatabaseCount('horarios_medicos', 0);
    }

    public function test_same_day_availability_uses_cochabamba_local_time_and_returns_unique_slots(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $patient = User::factory()->create();
        $this->createSchedule($doctor);

        $this->actingAs($patient)
            ->getJson('/api/v1/medical/availability?doctor_id='.$doctor->id.'&specialty='.urlencode('Medicina general').'&date=2026-10-05')
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0.starts_at', '2026-10-05T09:00:00-04:00')
            ->assertJsonPath('data.5.starts_at', '2026-10-05T11:30:00-04:00');
    }

    public function test_doctor_can_view_appointments_across_the_full_schedule_validity(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $schedule = $this->createSchedule($doctor);
        $schedule->forceFill(['vigente_hasta' => '2026-11-30'])->save();

        foreach ([
            ['date' => '2026-10-05T10:00:00-04:00', 'document' => 'FULL-RANGE-001'],
            ['date' => '2026-10-26T10:00:00-04:00', 'document' => 'FULL-RANGE-002'],
        ] as $index => $appointmentData) {
            $patient = User::factory()->create()->fresh();
            $this->actingAs($patient)
                ->postJson('/api/v1/medical/appointments', [
                    'doctor_id' => $doctor->id,
                    'schedule_id' => $schedule->id,
                    'starts_at' => $appointmentData['date'],
                    'patient' => [
                        'document_type' => 'CI',
                        'document_number' => $appointmentData['document'],
                        'first_name' => 'Paciente',
                        'last_name' => 'Rango '.$index,
                    ],
                ])
                ->assertCreated();
        }

        $this->actingAs($doctor)
            ->getJson('/api/v1/medical/doctor/calendar/validity')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.from', '2026-10-05')
            ->assertJsonPath('meta.to', '2026-11-30')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_patient_history_includes_melascan_evaluations_and_private_lesion_image(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('evaluaciones/faciales/lesion.jpg', 'private image content');

        $doctor = $this->createUserWithRole('doctor');
        $otherDoctor = $this->createUserWithRole('doctor');
        $patientUser = User::factory()->create();
        $patient = Patient::query()->create([
            'user_id' => $patientUser->id,
            'tipo_documento' => 'CI',
            'numero_documento' => 'MELASCAN-HISTORY-01',
            'nombres' => 'Paciente',
            'apellidos' => 'Historia',
        ]);
        Appointment::query()->create([
            'paciente_id' => $patient->id,
            'medico_id' => $doctor->id,
            'especialidad' => 'Dermatología',
            'inicio_at' => now()->addDay(),
            'fin_at' => now()->addDay()->addMinutes(30),
            'estado' => 'Pendiente',
        ]);
        $evaluation = Evaluacion::query()->create([
            'user_id' => $patientUser->id,
            'nombre_paciente' => 'Paciente Historia',
            'asimetria' => 1,
            'bordes' => 1,
            'color' => 0,
            'diametro' => 1,
            'evolucion' => 1,
            'sintomas_alarma' => 1,
            'antecedentes_familiares' => 0,
            'ubicacion_anatomica' => 'Brazo',
            'puntaje_total' => 4.5,
            'nivel_riesgo' => 'Alto',
            'imagen_facial_path' => 'evaluaciones/faciales/lesion.jpg',
            'ia2_status' => 'completado',
            'ia2_resultado' => ['class' => 'review_recommended', 'confidence' => 0.91],
            'ia2_procesado_en' => now(),
        ]);
        Storage::disk('local')->put('patient-evolution/'.$patient->id.'/follow-up.jpg', 'private follow-up photo');
        $evolutionPhoto = PatientEvolutionPhoto::query()->create([
            'patient_id' => $patient->id,
            'evaluation_id' => $evaluation->id,
            'uploaded_by' => $patientUser->id,
            'file_path' => 'patient-evolution/'.$patient->id.'/follow-up.jpg',
            'original_name' => 'follow-up.jpg',
            'taken_at' => '2026-10-04',
            'caption' => 'Control de la lesión',
        ]);

        $this->actingAs($doctor)
            ->getJson("/api/v1/medical/doctor/patients/{$patient->id}/history")
            ->assertOk()
            ->assertJsonPath('evaluations.0.id', $evaluation->id)
            ->assertJsonPath('evaluations.0.risk_level', 'Alto')
            ->assertJsonPath('evaluations.0.answers.asymmetry', 1)
            ->assertJsonPath('evaluations.0.location', 'Brazo')
            ->assertJsonPath('evaluations.0.ai_result.class', 'review_recommended')
            ->assertJsonPath('evaluations.0.evolution_photos.0.id', $evolutionPhoto->id)
            ->assertJsonPath('evaluations.0.evolution_photos.0.taken_at', '2026-10-04')
            ->assertJsonPath('evaluations.0.evolution_photos.0.caption', 'Control de la lesión')
            ->assertJsonPath('evaluations.0.evolution_photos.0.image_url', route('medical.evolution-photo.image', $evolutionPhoto));

        $this->get($this->app['url']->to('/api/v1/medical/doctor/evaluations/'.$evaluation->id.'/image'))
            ->assertOk()
            ->assertHeader('cache-control', 'no-store, private');
        $this->get(route('medical.evolution-photo.image', $evolutionPhoto))
            ->assertOk()
            ->assertHeader('cache-control', 'no-store, private');

        $this->actingAs($otherDoctor)
            ->getJson("/api/v1/medical/doctor/patients/{$patient->id}/history")
            ->assertForbidden();

        $this->getJson("/api/v1/medical/doctor/evaluations/{$evaluation->id}/image")
            ->assertForbidden();
        $this->get(route('medical.evolution-photo.image', $evolutionPhoto))
            ->assertForbidden();
    }

    public function test_patient_can_upload_and_view_their_evolution_photo_but_not_another_patients_photo(): void
    {
        Storage::fake('local');
        $patientUser = User::factory()->create();
        $patient = Patient::query()->create([
            'user_id' => $patientUser->id,
            'tipo_documento' => 'CI',
            'numero_documento' => 'MELASCAN-PHOTO-01',
            'nombres' => 'Paciente',
            'apellidos' => 'Seguimiento',
        ]);
        $evaluation = Evaluacion::query()->create([
            'user_id' => $patientUser->id,
            'nombre_paciente' => 'Paciente Seguimiento',
            'ubicacion_anatomica' => 'Brazo',
            'nivel_riesgo' => 'Moderado',
        ]);

        $this->actingAs($patientUser)
            ->post(route('seguimiento.photos.store'), [
                'evaluation_id' => $evaluation->id,
                'photo' => UploadedFile::fake()->image('evolucion.jpg'),
                'taken_at' => '2026-10-05',
                'caption' => 'Sin cambios visibles',
            ])
            ->assertRedirect(route('seguimiento'))
            ->assertSessionHas('status');

        $photo = PatientEvolutionPhoto::query()->firstOrFail();
        Storage::disk('local')->assertExists($photo->file_path);
        $this->get(route('seguimiento'))
            ->assertOk()
            ->assertSee('Seguimiento fotográfico de lesiones')
            ->assertSee('Sin cambios visibles');
        $this->get(route('medical.evolution-photo.image', $photo))
            ->assertOk()
            ->assertHeader('cache-control', 'no-store, private');

        $otherPatientUser = User::factory()->create();
        $this->actingAs($otherPatientUser)
            ->get(route('medical.evolution-photo.image', $photo))
            ->assertForbidden();
        $this->post(route('seguimiento.photos.store'), [
            'evaluation_id' => $evaluation->id,
            'photo' => UploadedFile::fake()->image('ajena.jpg'),
            'taken_at' => '2026-10-05',
        ])->assertNotFound();
    }

    public function test_doctor_can_call_patient_directly_from_pending_without_reception_or_nurse(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $patientUser = User::factory()->create();
        $schedule = $this->createSchedule($doctor);

        $this->actingAs($patientUser)->postJson('/api/v1/medical/appointments', [
            'doctor_id' => $doctor->id,
            'schedule_id' => $schedule->id,
            'starts_at' => '2026-10-05T10:00:00-04:00',
            'patient' => [
                'document_type' => 'CI',
                'document_number' => 'DIRECT-CALL-001',
                'first_name' => 'Paciente',
                'last_name' => 'Directo',
            ],
        ])->assertCreated();
        $appointment = Appointment::query()->firstOrFail();

        $this->actingAs($doctor)
            ->getJson('/api/v1/medical/doctor/dashboard?date=2026-10-05')
            ->assertOk()
            ->assertJsonPath('data.stats.pending', 1)
            ->assertJsonPath('data.stats.next_patient', 'Paciente');

        $this->postJson("/api/v1/medical/appointments/{$appointment->id}/call")
            ->assertOk()
            ->assertJsonPath('data.status', 'EnConsulta');

        $this->assertDatabaseHas('consultas', [
            'cita_id' => $appointment->id,
            'medico_id' => $doctor->id,
        ]);
    }

    public function test_patient_moves_through_reception_triage_consultation_and_completion(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $patientUser = User::factory()->create(['name' => 'Rosa Alvarez'])->fresh();
        $schedule = $this->createSchedule($doctor);
        $booking = [
            'doctor_id' => $doctor->id,
            'schedule_id' => $schedule->id,
            'starts_at' => '2026-10-05T10:00:00-04:00',
            'patient' => [
                'document_type' => 'CI',
                'document_number' => '1002',
                'first_name' => 'Rosa',
                'last_name' => 'Alvarez',
            ],
        ];

        $this->actingAs($patientUser)->postJson('/api/v1/medical/appointments', $booking)->assertCreated();
        $appointment = Appointment::query()->firstOrFail();

        $this->actingAs($this->createUserWithRole('reception'))
            ->postJson("/api/v1/medical/appointments/{$appointment->id}/check-in")
            ->assertOk();
        $this->actingAs($this->createUserWithRole('nurse'))
            ->postJson("/api/v1/medical/appointments/{$appointment->id}/triage/start")
            ->assertOk();
        $this->putJson("/api/v1/medical/appointments/{$appointment->id}/triage", [
            'temperatura_c' => 36.7,
            'presion_sistolica' => 118,
            'presion_diastolica' => 76,
            'frecuencia_cardiaca' => 72,
        ])->assertOk();
        $this->postJson("/api/v1/medical/appointments/{$appointment->id}/triage/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'EsperandoDoctor');

        $this->actingAs($doctor)
            ->getJson('/api/v1/medical/doctor/queue?date=2026-10-05')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->postJson("/api/v1/medical/appointments/{$appointment->id}/call")
            ->assertOk()
            ->assertJsonPath('data.status', 'EnConsulta');
        $this->putJson("/api/v1/medical/appointments/{$appointment->id}/consultation", [
            'evaluacion' => 'Evaluación clínica documentada.',
            'diagnostico_cie10' => 'J06.9',
            'diagnostico_texto' => 'Infección respiratoria aguda, no especificada',
            'plan' => 'Hidratación y control.',
        ])->assertOk();
        $this->postJson("/api/v1/medical/appointments/{$appointment->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'Finalizada');

        $this->actingAs($doctor)
            ->getJson('/api/v1/medical/doctor/reports?from=2026-10-05&to=2026-10-05')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.diagnosis', 'Infección respiratoria aguda, no especificada');
        $this->getJson('/api/v1/medical/doctor/reports?from=2026-10-06&to=2026-10-06')
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/medical/doctor/reports?from=2026-10-06&to=2026-10-05')
            ->assertStatus(422);

        $this->assertDatabaseHas('consultas', [
            'cita_id' => $appointment->id,
            'diagnostico_cie10' => 'J06.9',
        ]);

        $prescription = Prescription::query()->create([
            'consulta_id' => $appointment->consultation()->value('id'),
            'prescriptor_id' => $doctor->id,
            'indicaciones' => 'Indicaciones de prueba.',
            'emitida_at' => now(),
        ]);
        $prescription->items()->create([
            'medicamento' => 'Medicamento de prueba',
            'dosis' => '1 tableta',
            'frecuencia' => 'Cada 8 horas',
            'duracion' => '3 días',
        ]);
        $certificate = MedicalCertificate::query()->create([
            'consulta_id' => $appointment->consultation()->value('id'),
            'medico_id' => $doctor->id,
            'tipo' => 'Demostración (sin validez)',
            'desde' => '2026-10-05',
            'hasta' => '2026-10-05',
            'observaciones' => 'Documento ficticio para probar la generación.',
            'numero' => 'TEST-CERT-001',
            'emitido_at' => now(),
        ]);
        $this->get("/api/v1/medical/documents/prescription/{$prescription->id}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF', false);
        $this->get("/api/v1/medical/documents/certificate/{$certificate->id}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF', false);

        $this->assertDatabaseHas('historial_estados_cita', [
            'cita_id' => $appointment->id,
            'estado_nuevo' => 'Finalizada',
        ]);

        $this->actingAs($this->createUserWithRole('reception'))
            ->getJson("/api/v1/medical/appointments/{$appointment->id}")
            ->assertOk()
            ->assertJsonPath('data.triage', null)
            ->assertJsonPath('data.consultation', null);
    }

    public function test_patient_can_filter_doctors_by_city_and_modality_and_see_distance(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $doctor->forceFill([
            'clinic_city' => 'Cochabamba',
            'clinic_address' => 'Av. Central 123',
            'clinic_latitude' => -17.4,
            'clinic_longitude' => -66.15,
            'consultation_mode' => 'presencial',
        ])->save();
        $schedule = $this->createSchedule($doctor);
        $schedule->update(['especialidad' => 'Dermatología']);

        $otherDoctor = $this->createUserWithRole('doctor');
        $otherDoctor->forceFill([
            'clinic_city' => 'Vinto',
            'consultation_mode' => 'virtual',
        ])->save();
        $otherSchedule = $this->createSchedule($otherDoctor);
        $otherSchedule->update(['especialidad' => 'Dermatología']);

        $patient = User::factory()->create();
        $this->actingAs($patient)
            ->getJson('/api/v1/medical/doctors?specialty=Dermatolog%C3%ADa&city=Cochabamba&modality=presencial&lat=-17.4&lng=-66.15')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $doctor->id)
            ->assertJsonPath('data.0.clinic_address', 'Av. Central 123')
            ->assertJsonPath('data.0.distance_km', 0);
    }

    public function test_patient_appointments_page_includes_in_app_treatment_reminders(): void
    {
        $patient = User::factory()->create();

        $this->actingAs($patient)
            ->get('/dashboard/citas')
            ->assertOk()
            ->assertSee('Recordatorios y tratamiento')
            ->assertSee('no se envían por WhatsApp');
    }

    public function test_doctor_can_configure_web_routine_and_patient_can_check_in_for_adherence(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $patientUser = User::factory()->create();
        $schedule = $this->createSchedule($doctor);
        $this->actingAs($patientUser)->postJson('/api/v1/medical/appointments', [
            'doctor_id' => $doctor->id,
            'schedule_id' => $schedule->id,
            'starts_at' => '2026-10-05T10:00:00-04:00',
            'patient' => [
                'document_type' => 'CI',
                'document_number' => 'TREATMENT-1001',
                'first_name' => 'Paciente',
                'last_name' => 'Rutina',
            ],
        ])->assertCreated();
        $appointment = Appointment::query()->firstOrFail();

        $this->actingAs($doctor)
            ->postJson("/api/v1/medical/appointments/{$appointment->id}/call")
            ->assertOk();
        $this->putJson("/api/v1/medical/appointments/{$appointment->id}/consultation", [
            'evaluacion' => 'Evaluación clínica de prueba.',
            'diagnostico_texto' => 'Seguimiento dermatológico.',
            'treatment_name' => 'Crema indicada',
            'treatment_instructions' => 'Aplicar según indicación.',
            'treatment_starts_on' => '2026-10-05',
            'routine_am' => true,
            'routine_pm' => true,
            'follow_up_on' => '2026-10-07',
        ])->assertOk();
        $this->postJson("/api/v1/medical/appointments/{$appointment->id}/complete")->assertOk();

        $this->actingAs($patientUser)
            ->getJson('/api/v1/medical/patient/reminders')
            ->assertOk()
            ->assertJsonPath('data.0.treatment_name', 'Crema indicada')
            ->assertJsonPath('data.0.adherence_percent', 0)
            ->assertJsonCount(2, 'data.0.today_tasks')
            ->assertJsonPath('data.0.follow_up_reminder', true);

        $consultationId = $appointment->consultation()->value('id');
        $this->postJson('/api/v1/medical/patient/treatment-checkins', [
            'consultation_id' => $consultationId,
            'period' => 'am',
        ])->assertOk()->assertJsonPath('already_checked_in', false);
        $this->postJson('/api/v1/medical/patient/treatment-checkins', [
            'consultation_id' => $consultationId,
            'period' => 'am',
        ])->assertOk()->assertJsonPath('already_checked_in', true);
        $this->getJson('/api/v1/medical/patient/reminders')
            ->assertJsonPath('data.0.adherence_percent', 50)
            ->assertJsonPath('data.0.today_tasks.0.checked_in', true);

        $otherPatient = User::factory()->create();
        $this->actingAs($otherPatient)->postJson('/api/v1/medical/patient/treatment-checkins', [
            'consultation_id' => $consultationId,
            'period' => 'pm',
        ])->assertForbidden();
    }

    public function test_doctor_cannot_access_another_doctors_appointment(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $otherDoctor = $this->createUserWithRole('doctor');
        $patientUser = User::factory()->create()->fresh();
        $schedule = $this->createSchedule($doctor);
        $this->actingAs($patientUser)->postJson('/api/v1/medical/appointments', [
            'doctor_id' => $doctor->id,
            'schedule_id' => $schedule->id,
            'starts_at' => '2026-10-05T10:00:00-04:00',
            'patient' => [
                'document_type' => 'CI',
                'document_number' => '1003',
                'first_name' => 'Paciente',
                'last_name' => 'Prueba',
            ],
        ])->assertCreated();
        $appointment = Appointment::query()->firstOrFail();

        $this->actingAs($otherDoctor)
            ->getJson("/api/v1/medical/appointments/{$appointment->id}/clinical-summary")
            ->assertForbidden();
    }

    public function test_patient_can_view_appointments_page_and_cancel_pending_appointment(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $patientUser = User::factory()->create(['name' => 'Carlos Perez'])->fresh();
        $schedule = $this->createSchedule($doctor);

        $this->actingAs($patientUser)
            ->get('/dashboard/citas')
            ->assertOk()
            ->assertSee('Citas con Especialistas')
            ->assertSee('Formulario de Reserva Médica')
            ->assertSee('id="btn-nueva-cita-top"', false)
            ->assertSee('id="btn-agendar-primera-cita"', false)
            ->assertSee('data-bs-target="#tab-agendar"', false);

        $this->postJson('/api/v1/medical/appointments', [
            'doctor_id' => $doctor->id,
            'schedule_id' => $schedule->id,
            'starts_at' => '2026-10-05T09:30:00-04:00',
            'reason' => 'Revisión por lesión en rostro',
            'patient' => [
                'document_type' => 'CI',
                'document_number' => '2001',
                'first_name' => 'Carlos',
                'last_name' => 'Perez',
            ],
        ])->assertCreated();

        $appointment = Appointment::query()->firstOrFail();

        $this->actingAs($patientUser)
            ->get('/dashboard/citas')
            ->assertOk()
            ->assertSee('Revisión por lesión en rostro')
            ->assertSee('Cancelar Cita');

        // Doctor can see this appointment in their queue
        $this->actingAs($doctor)
            ->getJson('/api/v1/medical/doctor/dashboard?date=2026-10-05')
            ->assertOk()
            ->assertJsonPath('data.stats.pending', 1);

        // Patient cancels the appointment
        $this->actingAs($patientUser)
            ->postJson("/api/v1/medical/appointments/{$appointment->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'Cancelada');

        $this->assertDatabaseHas('citas', [
            'id' => $appointment->id,
            'estado' => 'Cancelada',
        ]);
    }

    public function test_specialist_dashboard_defaults_to_server_date_and_shows_patient_booking(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $patientUser = User::factory()->create()->fresh();
        $schedule = DoctorSchedule::query()->create([
            'medico_id' => $doctor->id,
            'especialidad' => 'Dermatología',
            'dia_semana' => 2,
            'hora_inicio' => '09:00',
            'hora_fin' => '12:00',
            'duracion_minutos' => 30,
            'vigente_desde' => '2026-10-06',
            'activo' => true,
        ]);

        $response = $this->actingAs($patientUser)->postJson('/api/v1/medical/appointments', [
            'doctor_id' => $doctor->id,
            'schedule_id' => $schedule->id,
            'starts_at' => '2026-10-06T10:00:00-04:00',
            'patient' => [
                'document_type' => 'CI',
                'document_number' => '2002',
                'first_name' => 'Paciente',
                'last_name' => 'Agenda',
            ],
        ]);
        $response->assertCreated();

        $this->travelTo(Carbon::parse('2026-10-06 02:00:00'));
        $appointment = Appointment::query()->firstOrFail();

        $this->actingAs($doctor)
            ->get('/especialista')
            ->assertOk()
            ->assertSee('id="work-date" value="2026-10-06"', false);

        $this->getJson('/api/v1/medical/doctor/dashboard')
            ->assertOk()
            ->assertJsonCount(1, 'data.appointments')
            ->assertJsonPath('data.appointments.0.id', $appointment->id)
            ->assertJsonPath('data.appointments.0.status', 'Pendiente');
    }

    public function test_demo_seeder_populates_each_specialist_portal_section_idempotently(): void
    {
        $doctor = $this->createUserWithRole('doctor');
        $this->createSchedule($doctor);
        $this->actingAs($doctor);

        $seeder = app(DemoConsultationsSeeder::class);
        $seeder->run();
        $seeder->run();

        $this->getJson('/api/v1/medical/doctor/dashboard?date=2026-10-05')
            ->assertOk()
            ->assertJsonCount(4, 'data.appointments')
            ->assertJsonPath('data.stats.pending', 2)
            ->assertJsonPath('data.stats.waiting', 1);

        $this->getJson('/api/v1/medical/doctor/calendar?from=2026-10-05&to=2026-10-05')
            ->assertOk()
            ->assertJsonCount(4, 'data');
        $this->getJson('/api/v1/medical/doctor/schedules')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/medical/doctor/absences')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/medical/doctor/reports?from=2026-10-05&to=2026-10-05')
            ->assertOk()
            ->assertOk()
            ->assertJsonCount(10, 'data');
        $this->getJson('/api/v1/medical/doctor/patients?q=DEMO')
            ->assertOk()
            ->assertJsonCount(14, 'data');

        $historyPatient = Patient::query()->where('numero_documento', 'DEMO-20261005-01')->firstOrFail();
        $this->getJson("/api/v1/medical/doctor/patients/{$historyPatient->id}/history")
            ->assertOk()
            ->assertJsonCount(1, 'timeline')
            ->assertJsonCount(1, 'timeline.0.prescriptions')
            ->assertJsonCount(1, 'timeline.0.orders')
            ->assertJsonPath('timeline.0.certificate.number', 'DEMO-20261005-01');

        $consultationAppointment = Appointment::query()
            ->where('motivo_consulta', 'CITA FICTICIA DE DEMOSTRACIÓN 04')
            ->firstOrFail();
        $this->getJson("/api/v1/medical/appointments/{$consultationAppointment->id}/clinical-summary")
            ->assertOk()
            ->assertJsonPath('data.status', 'EnConsulta')
            ->assertJsonPath('data.triage.temperature_c', 36.6)
            ->assertJsonPath('data.consultation.diagnosis_code', 'Z00.0');

        $this->assertDatabaseCount('triajes', 3);
        $this->assertDatabaseCount('consultas', 11);
        $this->assertDatabaseCount('recetas', 10);
        $this->assertDatabaseCount('ordenes_laboratorio', 10);
        $this->assertDatabaseCount('certificados_medicos', 2);
    }

    private function createUserWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    private function createSchedule(User $doctor): DoctorSchedule
    {
        return DoctorSchedule::query()->create([
            'medico_id' => $doctor->id,
            'especialidad' => 'Medicina general',
            'dia_semana' => 1,
            'hora_inicio' => '09:00',
            'hora_fin' => '12:00',
            'duracion_minutos' => 30,
            'vigente_desde' => '2026-10-05',
            'activo' => true,
        ]);
    }
}
