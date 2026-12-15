<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Evaluacion;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

// Note: This method uses the PDF facade from barryvdh/laravel-dompdf
// Install with: composer require barryvdh/laravel-dompdf

class SeguimientoController extends Controller
{
    public function index(Request $request)
    {
        $userId = auth()->id();

        $evaluaciones = Evaluacion::where('user_id', $userId)
            ->with('evolutionPhotos')
            ->orderBy('created_at', 'asc')
            ->get();

        $map = [
            'Bajo' => 1,
            'Moderado' => 2,
            'Alto' => 3,
        ];

        $labels = $evaluaciones->map(function($e) {
            return Carbon::parse($e->created_at)->format('Y-m-d');
        })->toArray();

        $values = $evaluaciones->map(function($e) use ($map) {
            return $map[$e->nivel_riesgo] ?? 0;
        })->toArray();

        return view('seguimiento', [
            'evaluaciones' => $evaluaciones,
            'labels' => $labels,
            'values' => $values,
        ]);
    }

    /**
     * Genera y descarga un PDF con el historial de evaluaciones del usuario.
     */
    public function pdf(Request $request)
    {
        $userId = auth()->id();

        $evaluaciones = Evaluacion::where('user_id', $userId)
            ->orderBy('created_at', 'asc')
            ->get();

        $labels = $evaluaciones->map(function($e) {
            return Carbon::parse($e->created_at)->format('d/m/Y H:i');
        })->toArray();

        // Render view to PDF using the PDF facade
        $pdf = null;
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('seguimiento_pdf', [
                'evaluaciones' => $evaluaciones,
                'labels' => $labels,
            ]);
            $fileName = 'seguimiento_' . ($userId ?: 'guest') . '_' . Str::slug(now()->format('Ymd_His')) . '.pdf';
            return $pdf->download($fileName);
        }

        // Fallback: return the HTML view as download with .html extension
        return response()->view('seguimiento_pdf', [
            'evaluaciones' => $evaluaciones,
            'labels' => $labels,
        ])->header('Content-Type', 'text/html');
    }
}
