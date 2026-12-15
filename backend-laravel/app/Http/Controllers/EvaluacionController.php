<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Evaluacion;
use App\Jobs\AnalizarImagenFacial;

class EvaluacionController extends Controller
{
    public function index() {
        return view('formulario'); // Esto buscará el archivo formulario.blade.php
    }

    /**
     * Calcula la ponderación y puntuación de riesgo clínico según ABCDE, preguntas clínicas y fototipos.
     */
    public function calcularRiesgoClinico(Request $request)
    {
        // 1. Puntaje base (Regla ABCDE: 0 a 5 pts)
        $puntajeBase = (float) (
            ($request->asimetria ?? 0) +
            ($request->bordes ?? 0) +
            ($request->color ?? 0) +
            ($request->diametro ?? 0) +
            ($request->evolucion ?? 0)
        );

        // 2. Ponderación por preguntas clínicas complementarias
        $factorClinico = 0.0;
        if (!empty($request->sintomas_alarma) && $request->sintomas_alarma == 1) {
            $factorClinico += 0.5; // Síntomas activos: dolor, picazón o sangrado
        }
        if (!empty($request->antecedentes_familiares) && $request->antecedentes_familiares == 1) {
            $factorClinico += 0.5; // Antecedentes familiares de primer grado
        }
        if (in_array($request->ubicacion_anatomica, ['Cabeza / Cuello', 'Torso / Espalda'])) {
            $factorClinico += 0.5; // Zonas de mayor fotoexposición acumulada y riesgo
        }

        // 3. Obtención de fototipos (del request o del perfil del usuario)
        $perfil = auth()->user()?->perfil;
        $colorPiel = $request->input('color_piel', $perfil?->color_piel ?? '');
        $colorCabello = $request->input('color_cabello', $perfil?->color_cabello ?? '');

        // 4. Ponderación por fototipos
        $factorFototipo = 0.0;
        $esPielMuyClara = str_contains($colorPiel, 'Muy Clara') || str_contains($colorPiel, 'Blanca');
        $esCabelloRubioPelirrojo = str_contains($colorCabello, 'Rubio') || str_contains($colorCabello, 'Pelirrojo');
        $esPielTriguena = str_contains($colorPiel, 'Trigueña') || str_contains($colorPiel, 'Intermedia');
        $esCabelloCastanoClaro = str_contains($colorCabello, 'Castaño Claro')
            || str_contains($colorCabello, 'Castaño')
            || str_contains($colorCabello, 'Marrón');

        if ($esPielMuyClara && $esCabelloRubioPelirrojo) {
            $factorFototipo = 1.5;
        } elseif ($esPielTriguena || $esCabelloCastanoClaro) {
            $factorFototipo = 0.5;
        } else {
            $factorFototipo = 0.0;
        }

        // Puntuación final acotada a la escala de 1 a 5
        $puntajeTotal = min(5.0, max(1.0, $puntajeBase + $factorFototipo + $factorClinico));

        $nivelRiesgo = "Bajo";
        if ($puntajeTotal >= 4.0) {
            $nivelRiesgo = "Alto";
        } elseif ($puntajeTotal >= 2.0) {
            $nivelRiesgo = "Moderado";
        }

        return [
            'puntaje_base'       => $puntajeBase,
            'factor_clinico'     => $factorClinico,
            'factor_fototipo'    => $factorFototipo,
            'puntaje_total'      => $puntajeTotal,
            'nivel_riesgo'       => $nivelRiesgo,
        ];
    }

    public function store(Request $request) {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'imagen_facial' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:10240'],
        ]);

        // Cálculo del riesgo integrando ABCDE + Clínico + Fototipos
        $calculo = $this->calcularRiesgoClinico($request);
        $puntos = $calculo['puntaje_total'];
        $riesgo = $calculo['nivel_riesgo'];

        // Guardamos en la Base de Datos
        $evaluacion = Evaluacion::create([
            'nombre_paciente' => $request->nombre,
            'user_id' => auth()->id(),
            'asimetria' => $request->asimetria,
            'bordes' => $request->bordes,
            'color' => $request->color,
            'diametro' => $request->diametro,
            'evolucion' => $request->evolucion,
            'sintomas_alarma' => $request->sintomas_alarma ?? 0,
            'antecedentes_familiares' => $request->antecedentes_familiares ?? 0,
            'ubicacion_anatomica' => $request->ubicacion_anatomica,
            'puntaje_total' => $puntos,
            'nivel_riesgo' => $riesgo,
            'ia2_status' => 'no_aplica',
        ]);

        if ($request->hasFile('imagen_facial')) {
            $path = $request->file('imagen_facial')->store('evaluaciones/faciales', 'local');
            $evaluacion->update([
                'imagen_facial_path' => $path,
                'ia2_status' => 'pendiente',
            ]);
            AnalizarImagenFacial::dispatch($evaluacion->id);
        }

        $nivelColor = ['Bajo' => 'success', 'Moderado' => 'warning', 'Alto' => 'danger'][$riesgo];
        $recomendaciones = [
            'Bajo' => [
                'Mantén tu piel protegida del sol con crema y ropa adecuada.',
                'Observa la mancha cada mes y registra cualquier cambio.',
                'Realiza un control dermatológico anual o según consejo médico.'
            ],
            'Moderado' => [
                'Agenda una revisión con un especialista en dermatología pronto.',
                'Evita la exposición solar intensa y usa protector de amplio espectro.',
                'Toma fotos periódicas de la lesión para comparar su evolución.'
            ],
            'Alto' => [
                'Busca atención médica inmediata; este resultado requiere seguimiento profesional.',
                'No ignores cambios de color, borde o volumen en la lesión.',
                'Si ya tienes una cita, lleva esta evaluación y tus registros previos.'
            ],
        ];

        return redirect()->route('evaluacion.result')->with([
            'nombre_paciente' => $request->nombre,
            'puntaje_total' => $puntos,
            'nivel_riesgo' => $riesgo,
            'nivel_color' => $nivelColor,
            'recomendaciones' => $recomendaciones[$riesgo],
        ]);
    }

    public function result(Request $request)
    {
        if (!session()->has('nivel_riesgo')) {
            return redirect()->route('dashboard');
        }

        return view('evaluacion_resultados');
    }
}