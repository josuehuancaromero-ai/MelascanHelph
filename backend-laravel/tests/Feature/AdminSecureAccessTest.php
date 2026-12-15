<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSecureAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_admin_login_is_not_added_to_the_regular_login_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('/secure-portal/admin-access-99');

        $this->get('/secure-portal/admin-access-99')
            ->assertOk()
            ->assertSee('Portal administrativo');
    }

    public function test_admin_credentials_open_the_protected_dashboard(): void
    {
        $admin = User::factory()->create()->fresh();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->post('/secure-portal/admin-access-99', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect('/secure-portal/admin-dashboard');

        $this->assertAuthenticatedAs($admin);
        $this->get('/secure-portal/admin-dashboard')
            ->assertOk()
            ->assertSee('Panel administrativo');
    }

    public function test_patient_or_doctor_credentials_are_rejected_and_session_is_destroyed(): void
    {
        foreach (['patient', 'doctor'] as $role) {
            $user = User::factory()->create()->fresh();
            $user->forceFill(['role' => $role])->save();

            $this->post('/secure-portal/admin-access-99', [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect('/secure-portal/admin-access-99')
                ->assertSessionHasErrors('email');

            $this->assertGuest();
        }
    }

    public function test_existing_non_admin_session_is_destroyed_when_visiting_admin_login(): void
    {
        $doctor = User::factory()->create()->fresh();
        $doctor->forceFill(['role' => 'doctor'])->save();

        $this->actingAs($doctor)
            ->get('/secure-portal/admin-access-99')
            ->assertRedirect('/secure-portal/admin-access-99')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_dashboard_redirects_guests_and_forbids_authenticated_non_admins(): void
    {
        $this->get('/secure-portal/admin-dashboard')
            ->assertRedirect('/secure-portal/admin-access-99');

        foreach (['patient', 'doctor'] as $role) {
            $user = User::factory()->create()->fresh();
            $user->forceFill(['role' => $role])->save();

            $this->actingAs($user)
                ->get('/secure-portal/admin-dashboard')
                ->assertForbidden();
        }
    }

    public function test_admin_visiting_patient_dashboard_is_redirected_to_admin_panel(): void
    {
        $admin = User::factory()->create()->fresh();
        $admin->forceFill(['role' => 'admin', 'status' => 'approved'])->save();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertRedirect('/secure-portal/admin-dashboard');
    }
}
