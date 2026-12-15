<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Perfil;
use App\Http\Controllers\EvaluacionController;
use Illuminate\Http\Request;

class PerfilStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_store_perfil_and_is_redirected_to_dashboard()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('perfil.store'), [
                'nombre_completo' => 'Test User',
                'edad' => 30,
                'donde_nacio' => 'Ciudad Test',
                'ubicacion_actual' => 'Zona Test',
                'plataforma' => 'WhatsApp',
                'color_cabello' => 'Negro',
                'color_piel' => 'Morena',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('perfils', [
            'user_id' => $user->id,
            'nombre_completo' => 'Test User',
            'color_piel' => 'Morena',
        ]);
    }

    public function test_returning_patient_is_sent_to_dashboard_instead_of_questionnaire()
    {
        $user = User::factory()->create();
        $this->createProfile($user);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($user)
            ->get(route('perfil.create'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_questionnaire_cannot_create_a_second_profile_for_the_same_patient()
    {
        $user = User::factory()->create();
        $profile = $this->createProfile($user, [
            'user_id' => $user->id,
            'nombre_completo' => 'Perfil existente',
        ]);

        $this->actingAs($user)
            ->post(route('perfil.store'), [
                'nombre_completo' => 'Intento duplicado',
                'edad' => 30,
                'donde_nacio' => 'Ciudad Test',
                'ubicacion_actual' => 'Zona Test',
                'plataforma' => 'WhatsApp',
                'color_cabello' => 'Negro',
                'color_piel' => 'Morena',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('perfils', 1);
        $this->assertDatabaseHas('perfils', [
            'id' => $profile->id,
            'nombre_completo' => 'Perfil existente',
        ]);
    }

    public function test_saved_hair_and_skin_colors_are_used_in_risk_calculation()
    {
        $user = User::factory()->create();
        $this->createProfile($user, [
            'color_cabello' => 'Rubio / Pelirrojo',
            'color_piel' => 'Muy Clara',
        ]);

        $this->actingAs($user);
        $result = app(EvaluacionController::class)->calcularRiesgoClinico(new Request([
            'asimetria' => 0,
            'bordes' => 0,
            'color' => 0,
            'diametro' => 0,
            'evolucion' => 0,
            'sintomas_alarma' => 0,
            'antecedentes_familiares' => 0,
            'ubicacion_anatomica' => 'Brazos / Manos',
        ]));

        $this->assertSame(1.5, $result['factor_fototipo']);
    }

    private function createProfile(User $user, array $overrides = []): Perfil
    {
        return Perfil::create(array_merge([
            'user_id' => $user->id,
            'nombre_completo' => 'Test User',
            'edad' => 30,
            'donde_nacio' => 'Ciudad Test',
            'ubicacion_actual' => 'Zona Test',
            'plataforma' => 'WhatsApp',
            'color_cabello' => 'Negro',
            'color_piel' => 'Morena',
        ], $overrides));
    }
}
