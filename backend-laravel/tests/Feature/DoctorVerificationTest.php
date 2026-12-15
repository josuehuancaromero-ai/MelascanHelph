<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class DoctorVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_accounts_are_approved_by_default_and_doctors_can_be_pending(): void
    {
        $patient = User::factory()->create();
        $doctor = User::factory()->create();
        $doctor->forceFill(['role' => 'doctor', 'status' => 'pending'])->save();

        $this->assertSame('approved', $patient->fresh()->status);
        $this->assertSame('pending', $doctor->fresh()->status);
    }

    public function test_patient_registration_creates_an_approved_account(): void
    {
        $this->post(route('register'), [
            'name' => 'Paciente de Prueba',
            'email' => 'paciente@example.test',
            'password' => 'password-segura',
            'password_confirmation' => 'password-segura',
        ])->assertRedirect(route('home'));

        $patient = User::query()->where('email', 'paciente@example.test')->firstOrFail();
        $this->assertSame('patient', $patient->role);
        $this->assertSame('approved', $patient->status);
    }

    public function test_admin_can_view_only_pending_doctors_and_approve_a_doctor(): void
    {
        $admin = $this->createUserWithRole('admin');
        $pending = $this->createDoctor('pending', 'Pendiente');
        $this->createDoctor('approved', 'Aprobado');
        $this->createDoctor('rejected', 'Rechazado');

        $this->actingAs($admin)
            ->get(route('admin.secure.doctors.pending'))
            ->assertOk()
            ->assertSee('Pendiente')
            ->assertDontSee('Aprobado')
            ->assertDontSee('Rechazado');

        $this->actingAs($admin)
            ->post(route('admin.secure.doctors.approve', $pending))
            ->assertRedirect(route('admin.secure.doctors.pending'))
            ->assertSessionHas('success');

        $this->assertSame('approved', $pending->fresh()->status);
    }

    public function test_admin_can_reject_a_pending_doctor_and_rejected_doctor_cannot_log_in(): void
    {
        $admin = $this->createUserWithRole('admin');
        $doctor = $this->createDoctor('pending', 'Solicitante');

        $this->actingAs($admin)
            ->post(route('admin.secure.doctors.reject', $doctor))
            ->assertRedirect(route('admin.secure.doctors.pending'))
            ->assertSessionHas('success');

        $this->assertSame('rejected', $doctor->fresh()->status);

        Auth::logout();

        $this->post(route('specialist.login.store'), [
            'email' => $doctor->email,
            'password' => 'password',
        ])->assertSessionHasErrors([
            'email' => 'La solicitud de acceso profesional fue rechazada. Comunícate con la administración.',
        ]);

        $this->assertGuest();
    }

    public function test_pending_doctor_cannot_log_in_and_sees_explanatory_message(): void
    {
        $doctor = $this->createDoctor('pending', 'Pendiente');

        $this->post(route('specialist.login.store'), [
            'email' => $doctor->email,
            'password' => 'password',
        ])->assertSessionHasErrors([
            'email' => 'Tu cuenta de especialista está pendiente de aprobación administrativa.',
        ]);

        $this->assertGuest();
    }

    public function test_approved_doctor_can_log_in(): void
    {
        $doctor = $this->createDoctor('approved', 'Aprobado');

        $this->post(route('specialist.login.store'), [
            'email' => $doctor->email,
            'password' => 'password',
        ])->assertRedirect(route('specialist.dashboard'));

        $this->assertAuthenticatedAs($doctor);
    }

    public function test_only_admins_can_open_verification_page_or_change_doctor_status(): void
    {
        $doctorToApprove = $this->createDoctor('pending', 'Aprobar');
        $doctorToReject = $this->createDoctor('pending', 'Rechazar');

        $this->get(route('admin.secure.doctors.pending'))
            ->assertRedirect(route('admin.secure.login'));

        foreach (['patient', 'doctor'] as $role) {
            $user = $this->createUserWithRole($role);

            $this->actingAs($user)
                ->get(route('admin.secure.doctors.pending'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('admin.secure.doctors.approve', $doctorToApprove))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('admin.secure.doctors.reject', $doctorToReject))
                ->assertForbidden();
        }

        $this->assertSame('pending', $doctorToApprove->fresh()->status);
        $this->assertSame('pending', $doctorToReject->fresh()->status);
    }

    public function test_approval_and_rejection_only_process_pending_doctor_accounts(): void
    {
        $admin = $this->createUserWithRole('admin');
        $patient = $this->createUserWithRole('patient');
        $approvedDoctor = $this->createDoctor('approved', 'Ya aprobado');

        $this->actingAs($admin)
            ->post(route('admin.secure.doctors.approve', $patient))
            ->assertSessionHas('error');

        $this->post(route('admin.secure.doctors.reject', $approvedDoctor))
            ->assertSessionHas('error');

        $this->assertSame('approved', $patient->fresh()->status);
        $this->assertSame('approved', $approvedDoctor->fresh()->status);
    }

    private function createUserWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->fresh();
    }

    private function createDoctor(string $status, string $name): User
    {
        $doctor = User::factory()->create(['name' => $name]);
        $doctor->forceFill(['role' => 'doctor', 'status' => $status])->save();

        return $doctor->fresh();
    }
}
