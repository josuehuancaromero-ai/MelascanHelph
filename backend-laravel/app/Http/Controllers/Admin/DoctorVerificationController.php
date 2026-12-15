<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\DoctorDecisionMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class DoctorVerificationController extends Controller
{
    public function index(): View
    {
        $doctors = User::query()
            ->where('role', 'doctor')
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->paginate(15);

        return view('admin.doctors.pending', compact('doctors'));
    }

    public function approve(int $id): RedirectResponse
    {
        $doctor = $this->pendingDoctor($id);

        if (! $doctor) {
            return redirect()
                ->route('admin.secure.doctors.pending')
                ->with('error', 'La solicitud no existe o ya fue procesada.');
        }

        $doctor->forceFill(['status' => 'approved'])->save();
        $this->notifyDoctorByEmail($doctor, true);

        return redirect()
            ->route('admin.secure.doctors.pending')
            ->with('success', "La cuenta de {$doctor->name} fue aprobada.");
    }

    public function reject(int $id): RedirectResponse
    {
        $doctor = $this->pendingDoctor($id);

        if (! $doctor) {
            return redirect()
                ->route('admin.secure.doctors.pending')
                ->with('error', 'La solicitud no existe o ya fue procesada.');
        }

        $doctor->forceFill(['status' => 'rejected'])->save();
        $this->notifyDoctorByEmail($doctor, false);

        return redirect()
            ->route('admin.secure.doctors.pending')
            ->with('success', "La solicitud de {$doctor->name} fue rechazada.");
    }

    private function pendingDoctor(int $id): ?User
    {
        return User::query()
            ->whereKey($id)
            ->where('role', 'doctor')
            ->where('status', 'pending')
            ->first();
    }

    private function notifyDoctorByEmail(User $doctor, bool $approved): void
    {
        try {
            Mail::to($doctor->email)->send(new DoctorDecisionMail($doctor, $approved));
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar correo de verificación web al médico: ' . $e->getMessage());
        }
    }
}
