<?php

namespace App\Http\Controllers;

use App\Models\Evaluacion;
use App\Models\Medical\Appointment;
use App\Models\Medical\DoctorSchedule;
use App\Models\Medical\Patient;
use App\Models\Perfil;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PacienteCitaController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $perfil = Perfil::where('user_id', $user->id)->first();
        $ultimaEvaluacion = Evaluacion::where('user_id', $user->id)
            ->latest()
            ->first();

        $patient = Patient::where('user_id', $user->id)->first();

        $citas = collect();
        if ($patient) {
            $citas = Appointment::query()
                ->with(['doctor', 'schedule', 'triage', 'consultation.prescriptions', 'consultation.certificate'])
                ->where('paciente_id', $patient->id)
                ->orderByDesc('inicio_at')
                ->get();
        }

        $specialties = DoctorSchedule::query()
            ->where('activo', true)
            ->distinct()
            ->orderBy('especialidad')
            ->pluck('especialidad')
            ->values();

        if ($specialties->isEmpty()) {
            $specialties = User::query()
                ->where('role', 'doctor')
                ->whereNotNull('professional_specialty')
                ->where('professional_specialty', '!=', '')
                ->distinct()
                ->orderBy('professional_specialty')
                ->pluck('professional_specialty')
                ->values();
        }

        if ($specialties->isEmpty()) {
            $specialties = collect(['Dermatología', 'Oncología Cutánea', 'Medicina General']);
        }

        $recommendedSpecialty = $ultimaEvaluacion ? 'Dermatología' : null;

        return view('patient.citas', compact(
            'user',
            'perfil',
            'ultimaEvaluacion',
            'citas',
            'specialties',
            'patient',
            'recommendedSpecialty'
        ));
    }
}
