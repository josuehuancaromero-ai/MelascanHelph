<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DoctorDecisionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $doctor,
        public bool $approved = true
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->approved
                ? '¡Tu cuenta en Melascan Médico fue aprobada!'
                : 'Actualización de tu solicitud en Melascan Médico',
        );
    }

    public function content(): Content
    {
        $name = e($this->doctor->name);
        $email = e($this->doctor->email);
        $license = e($this->doctor->medical_license_number ?: 'Verificada');
        $specialty = e($this->doctor->professional_specialty ?: 'Dermatología clínica');

        if ($this->approved) {
            $html = <<<HTML
<div style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;max-width:540px;margin:0 auto;padding:28px;background:#ffffff;border:1px solid #e2e8f0;border-radius:18px;color:#0f172a;">
    <div style="display:inline-block;padding:6px 12px;border-radius:999px;background:#dcfce7;color:#15803d;font-size:12px;font-weight:700;margin-bottom:14px;">CUENTA PROFESIONAL AUTORIZADA</div>
    <h2 style="margin:0 0 10px;color:#0b4b5b;font-size:22px;">¡Bienvenido a Melascan Médico, {$name}!</h2>
    <p style="font-size:15px;line-height:1.55;color:#334155;">El Administrador verificó tus credenciales profesionales y tu cuenta ya se encuentra <strong>activa</strong>:</p>
    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;margin:16px 0;font-size:14px;color:#1e293b;">
        <div><strong>Correo:</strong> {$email}</div>
        <div style="margin-top:4px;"><strong>Matrícula:</strong> {$license}</div>
        <div style="margin-top:4px;"><strong>Especialidad:</strong> {$specialty}</div>
    </div>
    <p style="font-size:14px;line-height:1.55;color:#475569;">Ya puedes abrir la aplicación <strong>Melascan Médico</strong> en tu iPhone e iniciar sesión para gestionar tu agenda, consultas CIE-10 e historias clínicas.</p>
</div>
HTML;
        } else {
            $html = <<<HTML
<div style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;max-width:540px;margin:0 auto;padding:28px;background:#ffffff;border:1px solid #e2e8f0;border-radius:18px;color:#0f172a;">
    <h2 style="margin:0 0 10px;color:#0b4b5b;font-size:20px;">Hola {$name},</h2>
    <p style="font-size:15px;line-height:1.55;color:#334155;">Te informamos que tu solicitud de acceso profesional en <strong>Melascan Médico</strong> no pudo ser autorizada en este momento.</p>
    <p style="font-size:14px;line-height:1.55;color:#475569;">Si deseas revisar tu número de matrícula o documentación profesional, por favor comunícate con la administración de Melascan.</p>
</div>
HTML;
        }

        return new Content(
            htmlString: $html,
        );
    }
}
