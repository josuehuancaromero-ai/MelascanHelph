<?php

namespace App\Http\Controllers;

use App\Models\Evaluacion;
use App\Models\Medical\Appointment;
use App\Models\Medical\Patient;
use App\Models\Medical\PatientEvolutionPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientEvolutionPhotoController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'evaluation_id' => ['required', 'integer', 'exists:evaluaciones,id'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'taken_at' => ['required', 'date', 'before_or_equal:today'],
            'caption' => ['nullable', 'string', 'max:1000'],
        ]);
        $patient = Patient::query()->where('user_id', $request->user()->id)->firstOrFail();
        $evaluation = Evaluacion::query()
            ->whereKey($data['evaluation_id'])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $file = $request->file('photo');
        $path = $file->store('patient-evolution/'.$patient->id, 'local');
        $saved = false;

        try {
            PatientEvolutionPhoto::query()->create([
                'patient_id' => $patient->id,
                'evaluation_id' => $evaluation->id,
                'uploaded_by' => $request->user()->id,
                'file_path' => $path,
                'original_name' => basename($file->getClientOriginalName()),
                'taken_at' => $data['taken_at'],
                'caption' => $data['caption'] ?? null,
            ]);
            $saved = true;
        } finally {
            if (! $saved) {
                Storage::disk('local')->delete($path);
            }
        }

        return redirect()
            ->route('seguimiento')
            ->with('status', 'La fotografía de evolución se guardó de forma privada.');
    }

    public function image(Request $request, PatientEvolutionPhoto $photo): StreamedResponse
    {
        $this->authorizePatientRecord($request, $photo->patient_id);
        abort_unless(Storage::disk('local')->exists($photo->file_path), 404, 'La fotografía ya no está disponible.');

        return Storage::disk('local')->response($photo->file_path, null, [
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function evaluationImage(Request $request, Evaluacion $evaluation): StreamedResponse
    {
        $patient = Patient::query()->where('user_id', $evaluation->user_id)->firstOrFail();
        $this->authorizePatientRecord($request, $patient->id);
        abort_unless($evaluation->imagen_facial_path, 404);
        abort_unless(Storage::disk('local')->exists($evaluation->imagen_facial_path), 404, 'La fotografía ya no está disponible.');

        return Storage::disk('local')->response($evaluation->imagen_facial_path, null, [
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizePatientRecord(Request $request, int $patientId): void
    {
        $authorized = match ($request->user()->role) {
            'patient' => (int) Patient::query()->whereKey($patientId)->value('user_id') === (int) $request->user()->id,
            'doctor' => Appointment::query()
                ->where('paciente_id', $patientId)
                ->where('medico_id', $request->user()->id)
                ->exists(),
            default => false,
        };

        abort_unless($authorized, 403, 'No tienes permiso para ver esta fotografía.');
    }
}
