<?php

namespace Database\Seeders;

use App\Models\Medical\Appointment;
use App\Models\Medical\AppointmentStateHistory;
use App\Models\Medical\Consultation;
use App\Models\Medical\DoctorSchedule;
use App\Models\Medical\LabOrder;
use App\Models\Medical\MedicalCertificate;
use App\Models\Medical\Patient;
use App\Models\Medical\Prescription;
use App\Models\Medical\Triage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoConsultationsSeeder extends Seeder
{
    public function run(): void
    {
        $doctor = User::query()->where('role', 'doctor')->orderBy('id')->firstOrFail();
        $now = now();
        $cases = [
            ['Ana', 'Prueba', 'L81.9', 'Alteración de pigmentación de la piel, caso ficticio', 'Seguimiento dermatológico de demostración.'],
            ['Bruno', 'Ejemplo', 'D22.9', 'Nevus melanocítico, caso ficticio', 'Control clínico de demostración.'],
            ['Carla', 'Demo', 'L30.9', 'Dermatitis, caso ficticio', 'Cuidados generales y control de demostración.'],
            ['Diego', 'Muestra', 'L98.9', 'Lesión de piel, caso ficticio', 'Revisión de seguimiento de demostración.'],
            ['Elena', 'Ficticia', 'Z00.0', 'Evaluación médica general, caso ficticio', 'Control preventivo de demostración.'],
            ['Fabian', 'Ejemplo', 'L81.9', 'Cambios de pigmentación, caso ficticio', 'Reevaluación de demostración.'],
            ['Gabriela', 'Prueba', 'D22.9', 'Nevus melanocítico, caso ficticio', 'Seguimiento anual de demostración.'],
            ['Hugo', 'Ficticio', 'L30.9', 'Irritación de piel, caso ficticio', 'Control posterior de demostración.'],
            ['Irene', 'Muestra', 'L98.9', 'Lesión cutánea, caso ficticio', 'Revisión de ejemplo.'],
            ['Julio', 'Demo', 'Z00.0', 'Evaluación general, caso ficticio', 'Cierre de demostración.'],
        ];

        DB::transaction(function () use ($doctor, $now, $cases): void {
            $this->seedDemoSchedules($doctor, $now);

            foreach ($cases as $index => [$firstName, $lastName, $diagnosisCode, $diagnosis, $plan]) {
                $sequence = $index + 1;
                $patient = Patient::query()->firstOrCreate(
                    ['numero_documento' => sprintf('DEMO-%s-%02d', $now->format('Ymd'), $sequence)],
                    [
                        'tipo_documento' => 'CI',
                        'nombres' => 'DEMO '.$firstName,
                        'apellidos' => $lastName,
                        'email' => null,
                    ]
                );
                $reason = 'CASO FICTICIO DE DEMOSTRACIÓN '.$sequence;
                $startsAt = $now->copy()->subDay()->startOfDay()->addHours(9 + $index);
                $appointment = Appointment::query()->firstOrCreate(
                    ['paciente_id' => $patient->id, 'motivo_consulta' => $reason],
                    [
                        'medico_id' => $doctor->id,
                        'horario_medico_id' => null,
                        'especialidad' => $doctor->professional_specialty ?: 'Dermatología',
                        'inicio_at' => $startsAt,
                        'fin_at' => $startsAt->copy()->addMinutes(30),
                        'estado' => 'Finalizada',
                        'creada_por' => $doctor->id,
                    ]
                );

                $appointment->forceFill(['estado' => 'Finalizada'])->save();
                foreach ([
                    [null, 'Pendiente', $startsAt],
                    ['Pendiente', 'EnConsulta', $startsAt->copy()->addMinutes(5)],
                    ['EnConsulta', 'Finalizada', $now],
                ] as [$previous, $next, $occurredAt]) {
                    AppointmentStateHistory::query()->firstOrCreate(
                        ['cita_id' => $appointment->id, 'estado_nuevo' => $next],
                        [
                            'estado_anterior' => $previous,
                            'actor_id' => $doctor->id,
                            'ocurrido_at' => $occurredAt,
                            'nota' => 'CASO FICTICIO DE DEMOSTRACIÓN',
                        ]
                    );
                }

                $consultation = Consultation::query()->firstOrCreate(
                    ['cita_id' => $appointment->id],
                    [
                        'medico_id' => $doctor->id,
                        'motivo' => $reason,
                        'historia_enfermedad' => 'Registro ficticio creado para probar el portal; no corresponde a una persona ni atención real.',
                        'evaluacion' => 'CASO DE DEMOSTRACIÓN. No utilizar para decisiones clínicas.',
                        'diagnostico_cie10' => $diagnosisCode,
                        'diagnostico_texto' => $diagnosis,
                        'plan' => $plan,
                        'iniciada_at' => $now->copy()->subMinutes(10),
                        'finalizada_at' => $now,
                    ]
                );

                $this->seedDemoDocuments($consultation, $doctor, $sequence, $now);
            }

            $this->seedDemoActiveAppointments($doctor, $now);
            $this->seedDemoAbsence($doctor, $now);
        });
    }

    private function seedDemoSchedules(User $doctor, $now): void
    {
        $weekday = $now->isoWeekday();
        $scheduleExists = DoctorSchedule::query()
            ->where('medico_id', $doctor->id)
            ->where('dia_semana', $weekday)
            ->where('activo', true)
            ->exists();

        if (!$scheduleExists) {
            DoctorSchedule::query()->create([
                'medico_id' => $doctor->id,
                'especialidad' => $doctor->professional_specialty ?: 'Dermatología',
                'dia_semana' => $weekday,
                'hora_inicio' => '09:00',
                'hora_fin' => '17:00',
                'duracion_minutos' => 30,
                'vigente_desde' => $now->toDateString(),
                'sede' => 'Sede de demostración',
                'activo' => true,
            ]);
        }
    }

    private function seedDemoDocuments(Consultation $consultation, User $doctor, int $sequence, $now): void
    {
        $prescription = Prescription::query()->firstOrCreate(
            ['consulta_id' => $consultation->id],
            [
                'prescriptor_id' => $doctor->id,
                'indicaciones' => 'Documento ficticio para demostración; no usar como prescripción real.',
                'emitida_at' => $now,
            ]
        );
        if (!$prescription->items()->exists()) {
            $prescription->items()->create([
                'medicamento' => 'Producto de demostración',
                'concentracion' => 'Registro ficticio',
                'forma_farmaceutica' => 'Muestra',
                'dosis' => 'No aplica',
                'via' => 'No aplica',
                'frecuencia' => 'Solo demostración',
                'duracion' => 'No válida para uso clínico',
                'cantidad' => '0',
                'instrucciones' => 'Elemento de ejemplo. No administrar.',
            ]);
        }

        $order = LabOrder::query()->firstOrCreate(
            ['consulta_id' => $consultation->id, 'tipo' => 'Imagen'],
            [
                'medico_id' => $doctor->id,
                'indicacion_clinica' => 'Orden ficticia para demostrar el historial clínico.',
                'emitida_at' => $now,
            ]
        );
        if (!$order->items()->exists()) {
            $order->items()->create([
                'nombre' => 'Imagen de prueba de demostración',
                'indicaciones' => 'No corresponde a una orden médica real.',
            ]);
        }

        if (in_array($sequence, [1, 6], true)) {
            MedicalCertificate::query()->firstOrCreate(
                ['consulta_id' => $consultation->id],
                [
                    'medico_id' => $doctor->id,
                    'tipo' => 'Demostración (sin validez)',
                    'desde' => $now->toDateString(),
                    'hasta' => $now->toDateString(),
                    'observaciones' => 'Documento ficticio sin validez médica ni legal.',
                    'numero' => sprintf('DEMO-%s-%02d', $now->format('Ymd'), $sequence),
                    'emitido_at' => $now,
                ]
            );
        }
    }

    private function seedDemoActiveAppointments(User $doctor, $now): void
    {
        $weekday = $now->isoWeekday();
        $schedule = DoctorSchedule::query()
            ->where('medico_id', $doctor->id)
            ->where('dia_semana', $weekday)
            ->where('activo', true)
            ->orderBy('hora_inicio')
            ->first();
        $nurseId = User::query()->where('role', 'nurse')->value('id') ?? $doctor->id;

        $demoAppointments = [
            ['Pendiente', '09:00', 'Luis', 'Demostración'],
            ['EnTriaje', '09:30', 'Marta', 'Ejemplo'],
            ['EsperandoDoctor', '10:00', 'Nora', 'Prueba'],
            ['EnConsulta', '10:30', 'Pablo', 'Ficticio'],
        ];

        foreach ($demoAppointments as $index => [$status, $time, $firstName, $lastName]) {
            $sequence = $index + 1;
            $patient = Patient::query()->firstOrCreate(
                ['numero_documento' => sprintf('DEMO-%s-A%02d', $now->format('Ymd'), $sequence)],
                [
                    'tipo_documento' => 'CI',
                    'nombres' => 'DEMO '.$firstName,
                    'apellidos' => $lastName,
                    'alergias' => 'Sin datos clínicos reales; paciente ficticio.',
                    'antecedentes_relevantes' => 'Historia de demostración.',
                ]
            );
            $reason = sprintf('CITA FICTICIA DE DEMOSTRACIÓN %02d', $sequence);
            $startsAt = $now->copy()->setTimeFromTimeString($time);
            $appointment = Appointment::query()->firstOrCreate(
                ['paciente_id' => $patient->id, 'motivo_consulta' => $reason],
                [
                    'medico_id' => $doctor->id,
                    'horario_medico_id' => $schedule?->id,
                    'especialidad' => $schedule?->especialidad ?: ($doctor->professional_specialty ?: 'Dermatología'),
                    'inicio_at' => $startsAt,
                    'fin_at' => $startsAt->copy()->addMinutes($schedule?->duracion_minutos ?: 30),
                    'estado' => 'Pendiente',
                    'creada_por' => $doctor->id,
                ]
            );

            $steps = [
                ['Pendiente', null, $startsAt->copy()->subMinutes(30)],
            ];
            if (in_array($status, ['EnTriaje', 'EsperandoDoctor', 'EnConsulta'], true)) {
                $steps[] = ['EnTriaje', 'Pendiente', $startsAt->copy()->subMinutes(20)];
            }
            if (in_array($status, ['EsperandoDoctor', 'EnConsulta'], true)) {
                $steps[] = ['EsperandoDoctor', 'EnTriaje', $startsAt->copy()->subMinutes(10)];
            }
            if ($status === 'EnConsulta') {
                $steps[] = ['EnConsulta', 'EsperandoDoctor', $now->copy()->subMinutes(5)];
            }

            foreach ($steps as [$next, $previous, $occurredAt]) {
                AppointmentStateHistory::query()->firstOrCreate(
                    ['cita_id' => $appointment->id, 'estado_nuevo' => $next],
                    [
                        'estado_anterior' => $previous,
                        'actor_id' => $doctor->id,
                        'ocurrido_at' => $occurredAt,
                        'nota' => 'CASO FICTICIO DE DEMOSTRACIÓN',
                    ]
                );
            }

            $appointment->forceFill([
                'estado' => $status,
                'check_in_at' => $status === 'Pendiente' ? null : $startsAt->copy()->subMinutes(25),
            ])->save();

            if ($status !== 'Pendiente') {
                $triage = Triage::query()->firstOrCreate(
                    ['cita_id' => $appointment->id],
                    [
                        'enfermero_id' => $nurseId,
                        'modificado_por' => $nurseId,
                        'peso_kg' => 68.5,
                        'altura_cm' => 170,
                        'temperatura_c' => 36.6,
                        'presion_sistolica' => 118,
                        'presion_diastolica' => 76,
                        'frecuencia_cardiaca' => 72,
                        'frecuencia_respiratoria' => 16,
                        'saturacion_oxigeno' => 98,
                        'dolor_escala' => 0,
                        'notas' => 'Signos vitales ficticios de demostración.',
                        'iniciado_at' => $startsAt->copy()->subMinutes(20),
                        'finalizado_at' => $status === 'EnTriaje' ? null : $startsAt->copy()->subMinutes(10),
                    ]
                );

                if ($status === 'EnConsulta') {
                    Consultation::query()->firstOrCreate(
                        ['cita_id' => $appointment->id],
                        [
                            'medico_id' => $doctor->id,
                            'triaje_id' => $triage->id,
                            'motivo' => $reason,
                            'historia_enfermedad' => 'Consulta abierta de demostración.',
                            'evaluacion' => 'Paciente ficticio. Información solo para probar el formulario.',
                            'diagnostico_cie10' => 'Z00.0',
                            'diagnostico_texto' => 'Consulta de ejemplo (no usar clínicamente).',
                            'plan' => 'Ejemplo de plan de demostración.',
                            'iniciada_at' => $now->copy()->subMinutes(5),
                        ]
                    );
                }
            }
        }
    }

    private function seedDemoAbsence(User $doctor, $now): void
    {
        $date = $now->copy()->subDays(10)->toDateString();
        DB::table('doctor_absences')->updateOrInsert(
            [
                'doctor_id' => $doctor->id,
                'starts_on' => $date,
                'ends_on' => $date,
            ],
            [
                'reason' => 'Ausencia ficticia de demostración (fecha pasada)',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }
}
