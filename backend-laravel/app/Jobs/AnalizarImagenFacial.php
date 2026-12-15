<?php

namespace App\Jobs;

use App\Models\Evaluacion;
use App\Services\AnalisisFacialService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AnalizarImagenFacial implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $evaluacionId)
    {
    }

    public function handle(AnalisisFacialService $analisisFacial): void
    {
        $evaluacion = Evaluacion::find($this->evaluacionId);

        if (!$evaluacion || !$evaluacion->imagen_facial_path) {
            return;
        }

        $evaluacion->update(['ia2_status' => 'procesando', 'ia2_error' => null]);

        try {
            $resultado = $analisisFacial->analizar($evaluacion->imagen_facial_path);
            $evaluacion->update([
                'ia2_status' => 'completado',
                'ia2_resultado' => $resultado,
                'ia2_procesado_en' => now(),
            ]);
        } catch (\Throwable $exception) {
            $evaluacion->update([
                'ia2_status' => 'error',
                'ia2_error' => $exception->getMessage(),
            ]);
            throw $exception;
        }
    }
}