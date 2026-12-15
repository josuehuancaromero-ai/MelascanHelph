<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\DoctorDecisionMail;
use App\Models\ApiToken;
use App\Models\Evaluacion;
use App\Models\Medical\Appointment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MobileAdminApiController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($data['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Credenciales no válidas para el portal administrativo.',
            ], 401);
        }

        if ($user->role !== 'admin') {
            return response()->json([
                'message' => 'Esta cuenta no tiene permisos de administrador.',
            ], 403);
        }

        $token = ApiToken::issueFor($user, 'ios-admin');

        return response()->json([
            'token' => $token,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $tokenRecord = $request->attributes->get('api_token_record');
        if ($tokenRecord instanceof ApiToken) {
            $tokenRecord->delete();
        }

        return response()->json(['message' => 'Sesión administrativa cerrada.']);
    }

    public function overview(): JsonResponse
    {
        $doctors = User::query()
            ->where('role', 'doctor')
            ->orderByDesc('created_at')
            ->get();

        $patients = User::query()
            ->with('perfil')
            ->where(function ($q) {
                $q->where('role', 'patient')->orWhereNull('role');
            })
            ->orderByDesc('created_at')
            ->get();

        $formatDoctor = fn (User $doc) => [
            'id' => $doc->id,
            'name' => $doc->name,
            'email' => $doc->email,
            'status' => $doc->status ?: 'pending',
            'professional_specialty' => $doc->professional_specialty ?: 'No especificada',
            'medical_license_number' => $doc->medical_license_number ?: 'No especificada',
            'professional_phone' => $doc->professional_phone,
            'clinic_city' => $doc->clinic_city,
            'consultation_mode' => $doc->consultation_mode ?: 'presencial',
            'requested_at' => $doc->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'),
        ];

        $formatPatient = fn (User $pat) => [
            'id' => $pat->id,
            'name' => $pat->perfil?->nombre_completo ?: $pat->name,
            'email' => $pat->email,
            'city' => $pat->perfil?->ubicacion_actual ?: 'Sin ubicación',
            'skin_tone' => $pat->perfil?->color_piel ?: 'No indicado',
            'registered_at' => $pat->created_at?->format('d/m/Y') ?? '—',
        ];

        $pending = $doctors->where('status', 'pending')->values()->map($formatDoctor);
        $approved = $doctors->where('status', 'approved')->values()->map($formatDoctor);
        $rejected = $doctors->where('status', 'rejected')->values()->map($formatDoctor);

        return response()->json([
            'data' => [
                'stats' => [
                    'pending_doctors' => $pending->count(),
                    'approved_doctors' => $approved->count(),
                    'rejected_doctors' => $rejected->count(),
                    'total_patients' => $patients->count(),
                    'total_evaluations' => Evaluacion::query()->count(),
                    'total_appointments' => Appointment::query()->count(),
                ],
                'pending_doctors' => $pending,
                'approved_doctors' => $approved,
                'rejected_doctors' => $rejected,
                'patients' => $patients->map($formatPatient)->values(),
            ],
        ]);
    }

    public function approveDoctor(int $id): JsonResponse
    {
        $doctor = User::query()
            ->whereKey($id)
            ->where('role', 'doctor')
            ->first();

        if (! $doctor) {
            return response()->json([
                'message' => 'La solicitud del especialista no existe.',
            ], 404);
        }

        $doctor->forceFill(['status' => 'approved'])->save();
        $this->sendDoctorDecisionEmail($doctor, approved: true);

        return response()->json([
            'message' => "La cuenta profesional de {$doctor->name} fue autorizada y activada.",
            'data' => [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'email' => $doctor->email,
                'status' => $doctor->status,
            ],
        ]);
    }

    public function rejectDoctor(int $id): JsonResponse
    {
        $doctor = User::query()
            ->whereKey($id)
            ->where('role', 'doctor')
            ->first();

        if (! $doctor) {
            return response()->json([
                'message' => 'La solicitud del especialista no existe.',
            ], 404);
        }

        $doctor->forceFill(['status' => 'rejected'])->save();
        $this->sendDoctorDecisionEmail($doctor, approved: false);

        return response()->json([
            'message' => "La solicitud de {$doctor->name} fue rechazada.",
            'data' => [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'email' => $doctor->email,
                'status' => $doctor->status,
            ],
        ]);
    }

    public function setPendingDoctor(int $id): JsonResponse
    {
        $doctor = User::query()
            ->whereKey($id)
            ->where('role', 'doctor')
            ->first();

        if (! $doctor) {
            return response()->json([
                'message' => 'El especialista no existe.',
            ], 404);
        }

        $doctor->forceFill(['status' => 'pending'])->save();

        return response()->json([
            'message' => "La cuenta de {$doctor->name} pasó nuevamente a revisión pendiente.",
            'data' => [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'email' => $doctor->email,
                'status' => $doctor->status,
            ],
        ]);
    }

    private function sendDoctorDecisionEmail(User $doctor, bool $approved): void
    {
        try {
            Mail::to($doctor->email)->send(new DoctorDecisionMail($doctor, $approved));
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar correo de decisión al especialista: ' . $e->getMessage());
        }
    }
}
