<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SpecialistRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_specialist_self_registration_is_not_available_outside_local_environment(): void
    {
        $this->withoutVite();
        config([
            'app.env' => 'testing',
            'services.specialist_self_registration' => true,
        ]);

        $this->get(route('specialist.login'))
            ->assertOk()
            ->assertDontSee('Crear cuenta de especialista')
            ->assertSee('Crear cuenta de paciente');

        $this->get(route('specialist.register'))->assertNotFound();
        $this->post(route('specialist.register.store'), $this->validSpecialistData())
            ->assertNotFound();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_local_specialist_registration_creates_a_pending_account(): void
    {
        $this->withoutVite();
        config([
            'app.env' => 'local',
            'services.specialist_self_registration' => true,
        ]);

        $this->get(route('specialist.login'))
            ->assertOk()
            ->assertSee('Crear cuenta de especialista')
            ->assertSee('Crear cuenta de paciente');

        $this->get(route('specialist.register'))
            ->assertOk()
            ->assertSee('Crear cuenta de especialista');

        $this->post(route('specialist.register.store'), $this->validSpecialistData())
            ->assertRedirect(route('specialist.login'))
            ->assertSessionHas('status');

        $specialist = User::query()->where('email', 'especialista@example.test')->firstOrFail();
        $this->assertSame('doctor', $specialist->role);
        $this->assertSame('pending', $specialist->status);
        $this->assertSame('LIC-PRUEBA-001', $specialist->medical_license_number);
        $this->assertSame('Dermatología', $specialist->professional_specialty);
        $this->assertTrue(Hash::check('password-segura', $specialist->password));
        $this->assertGuest();
        $this->get(route('specialist.dashboard'))->assertRedirect(route('login'));
    }

    public function test_staging_specialist_registration_requires_invitation_code_and_creates_pending_account(): void
    {
        $this->withoutVite();
        config([
            'app.env' => 'production',
            'services.specialist_self_registration' => true,
            'services.specialist_registration_code' => 'private-staging-invitation',
        ]);

        $this->get(route('specialist.login'))
            ->assertOk()
            ->assertSee('Crear cuenta de especialista');

        $this->get(route('specialist.register'))
            ->assertOk()
            ->assertSee('Código de invitación');

        $this->post(route('specialist.register.store'), $this->validSpecialistData([
            'registration_code' => 'incorrect-code',
        ]))
            ->assertSessionHasErrors('registration_code');

        $this->assertDatabaseCount('users', 0);

        $this->post(route('specialist.register.store'), $this->validSpecialistData([
            'registration_code' => 'private-staging-invitation',
        ]))
            ->assertRedirect(route('specialist.login'))
            ->assertSessionHas('status');

        $specialist = User::query()->where('email', 'especialista@example.test')->firstOrFail();
        $this->assertSame('doctor', $specialist->role);
        $this->assertSame('pending', $specialist->status);
        $this->assertGuest();
    }

    public function test_registration_flag_alone_does_not_enable_specialist_signup_in_production(): void
    {
        $this->withoutVite();
        config([
            'app.env' => 'production',
            'services.specialist_self_registration' => true,
            'services.specialist_registration_code' => null,
        ]);

        $this->get(route('specialist.login'))
            ->assertOk()
            ->assertDontSee('Crear cuenta de especialista');

        $this->get(route('specialist.register'))->assertNotFound();
    }

    public function test_specialist_email_and_license_must_be_unique(): void
    {
        $this->withoutVite();
        config([
            'app.env' => 'local',
            'services.specialist_self_registration' => true,
        ]);
        User::factory()->create([
            'email' => 'especialista@example.test',
            'medical_license_number' => 'LIC-PRUEBA-001',
        ]);

        $this->post(route('specialist.register.store'), $this->validSpecialistData())
            ->assertSessionHasErrors(['email', 'medical_license_number']);

        $this->assertDatabaseCount('users', 1);
    }

    private function validSpecialistData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Especialista de Prueba',
            'email' => 'especialista@example.test',
            'medical_license_number' => 'LIC-PRUEBA-001',
            'professional_specialty' => 'Dermatología',
            'professional_phone' => '555-0100',
            'password' => 'password-segura',
            'password_confirmation' => 'password-segura',
        ], $overrides);
    }
}
