<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpecialistAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_specialist_login_button_page_is_available_and_login_requires_doctor_role(): void
    {
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión especialista');
        $this->get('/especialista/login')->assertOk()->assertSee('Ingresar al portal médico');

        $patient = User::factory()->create()->fresh();
        $this->post('/especialista/login', [
            'email' => $patient->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $doctor = User::factory()->create()->fresh();
        $doctor->forceFill(['role' => 'doctor'])->save();
        $this->post('/especialista/login', [
            'email' => $doctor->email,
            'password' => 'password',
        ])->assertRedirect('/especialista');
        $this->assertAuthenticatedAs($doctor);
        $this->get('/especialista')->assertOk()->assertSee('Dashboard principal');
        $this->get('/dashboard')->assertRedirect('/especialista');
    }

    public function test_patient_login_cannot_authenticate_a_specialist_account(): void
    {
        $doctor = User::factory()->create()->fresh();
        $doctor->forceFill(['role' => 'doctor'])->save();

        $this->post('/login', [
            'email' => $doctor->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_active_specialist_session_redirects_to_its_portal_instead_of_showing_forbidden(): void
    {
        $doctor = User::factory()->create()->fresh();
        $doctor->forceFill(['role' => 'doctor'])->save();

        $this->actingAs($doctor)
            ->get('/dashboard')
            ->assertRedirect('/especialista');
    }

    public function test_active_patient_session_redirects_away_from_specialist_portal(): void
    {
        $patient = User::factory()->create()->fresh();

        $this->actingAs($patient)
            ->get('/especialista')
            ->assertRedirect('/dashboard');
    }

    public function test_doctor_api_endpoints_authorization(): void
    {
        $this->getJson('/api/v1/medical/doctor/dashboard')
            ->assertStatus(401);

        $patient = User::factory()->create()->fresh();
        $this->actingAs($patient)
            ->getJson('/api/v1/medical/doctor/dashboard')
            ->assertStatus(403);

        $doctor = User::factory()->create()->fresh();
        $doctor->forceFill(['role' => 'doctor'])->save();
        $this->actingAs($doctor)
            ->getJson('/api/v1/medical/doctor/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => ['stats', 'appointments'], 'updated_at']);

        $this->actingAs($doctor)
            ->postJson('/api/v1/medical/doctor/profile', [
                'name' => 'Dr. Test',
                'professional_specialty' => 'Dermatología',
                'clinic_address' => 'Av. Central 123',
                'clinic_city' => 'Cochabamba',
                'clinic_latitude' => -17.4,
                'clinic_longitude' => -66.15,
                'consultation_mode' => 'presencial',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Dr. Test')
            ->assertJsonPath('data.professional_specialty', 'Dermatología')
            ->assertJsonPath('data.clinic_city', 'Cochabamba')
            ->assertJsonPath('data.consultation_mode', 'presencial');

        $this->postJson('/api/v1/medical/doctor/profile', [
            'name' => 'Dr. Test',
            'clinic_latitude' => -17.4,
        ])->assertUnprocessable();
    }
}
