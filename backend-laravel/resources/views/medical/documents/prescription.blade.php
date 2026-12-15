<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><style>
    body{font-family:DejaVu Sans,sans-serif;color:#172b3d;font-size:12px}h1{color:#245a9b;font-size:20px}.muted{color:#607386}.line{border-bottom:1px solid #cad7e2;padding:10px 0}.item{padding:9px;border-bottom:1px solid #e4ebf0}.signature{margin-top:60px;text-align:right}
</style></head>
<body>
    @php($consultation = $document->consultation)
    @php($appointment = $consultation?->appointment)
    @php($patient = $appointment?->patient)
    @php($doctor = $appointment?->doctor)
    <h1>Receta médica</h1>
    <div class="line"><strong>Paciente:</strong> {{ trim(($patient?->nombres ?? '').' '.($patient?->apellidos ?? '')) }}<br>
        <strong>Documento:</strong> {{ $patient?->numero_documento }}<br>
        <strong>Emitida:</strong> {{ $document->emitida_at?->format('d/m/Y H:i') }}</div>
    <div class="line"><strong>Profesional:</strong> {{ $doctor?->name }}<br>
        <strong>Especialidad:</strong> {{ $doctor?->professional_specialty }}<br>
        <strong>Matrícula:</strong> {{ $doctor?->medical_license_number }}</div>
    <h2>Prescripción</h2>
    @foreach($document->items as $item)
        <div class="item"><strong>{{ $item->medicamento }}</strong> {{ $item->concentracion }} {{ $item->forma_farmaceutica }}<br>
            Dosis: {{ $item->dosis }} · Vía: {{ $item->via }} · Frecuencia: {{ $item->frecuencia }} · Duración: {{ $item->duracion }}<br>
            Cantidad: {{ $item->cantidad }}<br>{{ $item->instrucciones }}</div>
    @endforeach
    <p>{{ $document->indicaciones }}</p>
    <div class="signature">
        @if($doctor?->professional_signature_path)
            <img src="{{ storage_path('app/public/'.$doctor->professional_signature_path) }}" style="max-width:180px;max-height:70px"><br>
        @endif
        {{ $doctor?->name }}<br>{{ $doctor?->medical_license_number }}
    </div>
</body></html>
