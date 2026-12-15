<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><style>
    body{font-family:DejaVu Sans,sans-serif;color:#172b3d;font-size:13px;line-height:1.7}h1{color:#245a9b;font-size:21px;text-align:center;margin:35px 0}.body{margin-top:35px}.signature{margin-top:70px;text-align:right}
</style></head>
<body>
    @php($consultation = $document->consultation)
    @php($patient = $consultation?->appointment?->patient)
    @php($doctor = $consultation?->appointment?->doctor)
    <h1>CERTIFICADO MÉDICO</h1>
    <p>Certificado N.º {{ $document->numero }}</p>
    <div class="body">
        <p>Se certifica que {{ trim(($patient?->nombres ?? '').' '.($patient?->apellidos ?? '')) }},
            documento {{ $patient?->numero_documento }}, fue atendido/a por el/la profesional
            {{ $doctor?->name }} el {{ $document->emitido_at?->format('d/m/Y') }}.</p>
        <p>Tipo: {{ $document->tipo }}.</p>
        <p>Período autorizado: desde {{ $document->desde?->format('d/m/Y') }}
            @if($document->hasta) hasta {{ $document->hasta->format('d/m/Y') }} @endif.</p>
        <p>{{ $document->observaciones }}</p>
    </div>
    <div class="signature">
        @if($doctor?->professional_signature_path)
            <img src="{{ storage_path('app/public/'.$doctor->professional_signature_path) }}" style="max-width:180px;max-height:70px"><br>
        @endif
        {{ $doctor?->name }}<br>{{ $doctor?->professional_specialty }}<br>Matrícula: {{ $doctor?->medical_license_number }}
    </div>
</body></html>
