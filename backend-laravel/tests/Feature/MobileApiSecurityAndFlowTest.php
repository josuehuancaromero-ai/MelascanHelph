<?php

namespace Tests\Feature;

use App\Mail\DoctorDecisionMail;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MobileApiSecurityAndFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_protected_mobile_endpoints_reject_unauthenticated_requests(): void
    {
        $this->getJson('/api/v1/mobile/evaluations')->assertStatus(401);
        $this->getJson('/api/v1/mobile/appointments')->assertStatus(401);
        $this->getJson('/api/v1/mobile/doctor/dashboard')->assertStatus(401);
        $this->getJson('/api/v1/mobile/admin/overview')->assertStatus(401);
    }

    public function test_role_isolation_prevents_patient_from_accessing_admin_or_doctor_endpoints(): void
    {
        $patient = User::factory()->create(['role' => 'patient', 'status' => 'approved']);
        $token = ApiToken::issueFor($patient, 'test-patient');

        $this->withToken($token)
            ->getJson('/api/v1/mobile/admin/overview')
            ->assertStatus(403);

        $this->withToken($token)
            ->getJson('/api/v1/mobile/doctor/dashboard')
            ->assertStatus(403);
    }

    public function test_full_doctor_approval_and_patient_clinical_flow_with_tokens(): void
    {
        // 1. Crear Admin
        $admin = User::factory()->create([
            'email' => 'admin@melascan.test',
            'password' => 'secret123',
        ]);
        $admin->forceFill(['role' => 'admin', 'status' => 'approved'])->save();

        // 2. Médico solicita registro -> queda en estado pending
        $regDoctor = $this->postJson('/api/v1/mobile/doctor/register', [
            'name' => 'Dra. Laura Test',
            'email' => 'laura@clinica.test',
            'medical_license_number' => 'CMP-99001',
            'professional_specialty' => 'Dermatologia',
            'password' => 'doctor1234',
        ]);
        $regDoctor->assertStatus(201)->assertJsonPath('data.status', 'pending');
        $doctorId = $regDoctor->json('data.id');

        // 3. Médico intenta iniciar sesión antes de ser aprobado -> 403
        $this->postJson('/api/v1/mobile/doctor/login', [
            'email' => 'laura@clinica.test',
            'password' => 'doctor1234',
        ])->assertStatus(403);

        // 4. Admin inicia sesión, obtiene token y aprueba al médico
        $adminLogin = $this->postJson('/api/v1/mobile/admin/login', [
            'email' => 'admin@melascan.test',
            'password' => 'secret123',
        ]);
        $adminLogin->assertOk();
        $adminToken = $adminLogin->json('token');

        $this->withToken($adminToken)
            ->postJson("/api/v1/mobile/admin/doctors/{$doctorId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        // 5. Médico ya autorizado inicia sesión y recibe su Bearer token
        $docLogin = $this->postJson('/api/v1/mobile/doctor/login', [
            'email' => 'laura@clinica.test',
            'password' => 'doctor1234',
        ]);
        $docLogin->assertOk();
        $docToken = $docLogin->json('token');

        // 6. Paciente se registra, completa perfil, realiza evaluación ABCDE y agenda cita
        $patReg = $this->postJson('/api/v1/mobile/register', [
            'name' => 'Carlos Paciente',
            'email' => 'carlos@paciente.test',
            'password' => 'paciente123',
        ]);
        $patReg->assertStatus(201);
        $patToken = $patReg->json('token');

        $this->withToken($patToken)
            ->postJson('/api/v1/mobile/profile', [
                'nombre_completo' => 'Carlos Paciente',
                'edad' => 30,
                'donde_nacio' => 'Cochabamba',
                'ubicacion_actual' => 'Zona Norte',
                'plataforma' => 'WhatsApp',
                'color_cabello' => 'Negro',
                'color_piel' => 'Trigueña',
            ])
            ->assertOk();

        $this->withToken($patToken)
            ->postJson('/api/v1/mobile/evaluations', [
                'asimetria' => 1,
                'bordes' => 1,
                'color' => 1,
                'diametro' => 1,
                'evolucion' => 0,
                'sintomas_alarma' => 1,
                'antecedentes_familiares' => 0,
                'ubicacion_anatomica' => 'Cabeza / Cuello',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.nivel_riesgo', 'Alto');

        $apptResp = $this->withToken($patToken)
            ->postJson('/api/v1/mobile/appointments', [
                'doctor_id' => $doctorId,
                'specialty' => 'Dermatologia',
                'starts_at' => now()->addDay()->setTime(10, 0)->toIso8601String(),
                'reason' => 'Revisión de lunar',
            ]);
        $apptResp->assertStatus(201);
        $appointmentId = $apptResp->json('data.id');

        // 7. El médico ve la cita en su dashboard, llama al paciente y finaliza consulta
        $this->withToken($docToken)
            ->getJson('/api/v1/mobile/doctor/dashboard')
            ->assertOk()
            ->assertJsonCount(1, 'data.appointments');

        $this->withToken($docToken)
            ->postJson("/api/v1/mobile/doctor/appointments/{$appointmentId}/call")
            ->assertOk()
            ->assertJsonPath('data.status', 'EnConsulta');

        $this->withToken($docToken)
            ->putJson("/api/v1/mobile/doctor/appointments/{$appointmentId}/consultation", [
                'evaluacion' => 'Dermatoscopía realizada',
                'diagnostico_cie10' => 'D22.9',
                'diagnostico_texto' => 'Nevus melanocítico común',
                'finalize' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'Finalizada');
    }

    public function test_google_oauth_otp_password_reset_and_biometric_login_flows(): void
    {
        config([
            'app.debug' => true,
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        // 1. Google OAuth redirect + dev-complete (Paciente) -> redirige a melascan://oauth?token=...
        $redirectPage = $this->get('/api/v1/mobile/oauth/google/redirect?role=patient');
        $redirectPage->assertOk();
        preg_match('/name="state" value="([^"]+)"/', $redirectPage->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? '');

        $complete = $this->post('/api/v1/mobile/oauth/google/dev-complete', [
            'state' => $matches[1],
            'email' => 'google.user@paciente.test',
            'name' => 'Google Paciente',
        ]);
        $complete->assertRedirectContains('melascan://oauth?token=mls_');

        // 2. OTP de 6 dígitos (enviar y verificar)
        $otpSend = $this->postJson('/api/v1/mobile/auth/otp/send', [
            'email' => 'google.user@paciente.test',
            'role' => 'patient',
        ]);
        $otpSend->assertOk();
        $code = $otpSend->json('dev_code');
        $this->assertSame(6, strlen((string) $code));

        $otpVerify = $this->postJson('/api/v1/mobile/auth/otp/verify', [
            'email' => 'google.user@paciente.test',
            'code' => $code,
            'role' => 'patient',
        ]);
        $otpVerify->assertOk()->assertJsonPath('data.email', 'google.user@paciente.test');
        $patToken = $otpVerify->json('token');

        // 3. Enrolar Face ID biométrico y probar login biométrico rápido
        $enroll = $this->withToken($patToken)
            ->postJson('/api/v1/mobile/auth/biometric-enroll')
            ->assertOk();
        $bioToken = $enroll->json('biometric_token');

        $this->postJson('/api/v1/mobile/auth/biometric-login', [
            'biometric_token' => $bioToken,
            'role' => 'patient',
        ])->assertOk()->assertJsonPath('data.email', 'google.user@paciente.test');

        // 4. Recuperación de contraseña con código de 6 dígitos
        $pwdSend = $this->postJson('/api/v1/mobile/auth/password/send-code', [
            'email' => 'google.user@paciente.test',
            'role' => 'patient',
        ])->assertOk();
        $resetCode = $pwdSend->json('dev_code');

        $this->postJson('/api/v1/mobile/auth/password/reset', [
            'email' => 'google.user@paciente.test',
            'code' => $resetCode,
            'password' => 'nuevaClave2026',
            'role' => 'patient',
        ])->assertOk();

        $this->postJson('/api/v1/mobile/login', [
            'email' => 'google.user@paciente.test',
            'password' => 'nuevaClave2026',
        ])->assertOk();
    }

    public function test_doctor_application_status_polling_and_approval_email_dispatch(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['email' => 'admin2@melascan.test', 'password' => 'secret123']);
        $admin->forceFill(['role' => 'admin', 'status' => 'approved'])->save();
        $adminToken = ApiToken::issueFor($admin, 'test-admin');

        $reg = $this->postJson('/api/v1/mobile/doctor/register', [
            'name' => 'Dr. Marco Verifica',
            'email' => 'marco@clinica.test',
            'medical_license_number' => 'CMP-55210',
            'professional_specialty' => 'Dermatología clínica',
            'password' => 'doctor1234',
        ])->assertStatus(201);
        $doctorId = $reg->json('data.id');

        // Antes de aprobar: estado = pending
        $this->getJson('/api/v1/mobile/doctor/application-status?email=marco@clinica.test')
            ->assertOk()
            ->assertJsonPath('status', 'pending');

        // El Administrador aprueba -> dispara correo y cambia estado a approved
        $this->withToken($adminToken)
            ->postJson("/api/v1/mobile/admin/doctors/{$doctorId}/approve")
            ->assertOk();

        $this->getJson('/api/v1/mobile/doctor/application-status?email=marco@clinica.test')
            ->assertOk()
            ->assertJsonPath('status', 'approved');

        Mail::assertSent(DoctorDecisionMail::class, function (DoctorDecisionMail $mail) {
            return $mail->hasTo('marco@clinica.test') && $mail->approved === true;
        });
    }

    public function test_doctor_cannot_view_patients_assigned_to_other_doctors(): void
    {
        // Doctor A (tiene una cita con Pedro)
        $docA = User::factory()->create(['email' => 'docA@clinica.test', 'password' => 'doctor1234']);
        $docA->forceFill(['role' => 'doctor', 'status' => 'approved'])->save();
        $tokenA = ApiToken::issueFor($docA, 'doc-a');

        // Doctor B / Dr. Ewin (no tiene citas con Pedro)
        $docEwin = User::factory()->create(['email' => 'ewin@clinica.test', 'password' => 'doctor1234']);
        $docEwin->forceFill(['role' => 'doctor', 'status' => 'approved'])->save();
        $tokenEwin = ApiToken::issueFor($docEwin, 'doc-ewin');

        // Paciente Pedro agenda cita únicamente con Doctor A
        $patReg = $this->postJson('/api/v1/mobile/register', [
            'name' => 'Pedro Martinez',
            'email' => 'pedro@paciente.test',
            'password' => 'paciente123',
        ])->assertStatus(201);
        $patToken = $patReg->json('token');

        $apptResp = $this->withToken($patToken)->postJson('/api/v1/mobile/appointments', [
            'doctor_id' => $docA->id,
            'specialty' => 'Dermatología clínica',
            'starts_at' => now()->addDay()->setTime(11, 0)->toIso8601String(),
            'reason' => 'Control de lunar',
        ])->assertStatus(201);
        $patientId = $apptResp->json('data.paciente_id');

        // Doctor A sí ve a Pedro en su lista y puede abrir su historia clínica
        $this->withToken($tokenA)
            ->getJson('/api/v1/mobile/doctor/patients')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($tokenA)
            ->getJson("/api/v1/mobile/doctor/patients/{$patientId}/history")
            ->assertOk();

        // Doctor Ewin ve 0 pacientes y recibe 403 si intenta abrir el expediente de Pedro
        $this->withToken($tokenEwin)
            ->getJson('/api/v1/mobile/doctor/patients')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withToken($tokenEwin)
            ->getJson("/api/v1/mobile/doctor/patients/{$patientId}/history")
            ->assertStatus(403);
    }
}
