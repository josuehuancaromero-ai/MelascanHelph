@extends('layouts.panel')

@section('contenido_panel')
<div class="row justify-content-center">
    <div class="col-md-10 col-lg-8 col-sm-12">
        <div class="card shadow border-0" style="border-radius: 15px;">
            <!-- Encabezado Rojo Médico -->
            <div class="card-header text-white text-center" style="background-color: #d32f2f; border-radius: 15px 15px 0 0;">
                <h3 class="mb-0 py-2">MELASCAN: Triaje ABCDE</h3>
                <p class="mb-0 small text-white-50">Evaluación clínica dermatológica y análisis de riesgo contextual</p>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('evaluacion.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <!-- Datos del Paciente -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">Nombre del Paciente</label>
                        <input type="text" name="nombre" class="form-control" placeholder="Ej. Juan Perez" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Fotografía facial para análisis dermocosmético <span class="text-muted fw-normal">(opcional)</span></label>
                        <input type="file" name="imagen_facial" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">Usa una fotografía frontal, bien iluminada y sin filtros.</div>
                    </div>

                    <!-- Sección 1: Regla ABCDE -->
                    <hr class="my-4">
                    <h5 class="fw-bold mb-3 text-dark">
                        <i class="bi bi-search text-danger me-1"></i> Regla ABCDE (Observación visual):
                    </h5>
                    
                    @foreach([
                        'asimetria' => '¿La lesión es asimétrica?', 
                        'bordes' => '¿Tiene bordes irregulares?', 
                        'color' => '¿Tiene más de dos colores?', 
                        'diametro' => '¿Mide más de 6mm?', 
                        'evolucion' => '¿Ha cambiado recientemente?'
                    ] as $key => $pregunta)
                    <div class="mb-3 d-flex justify-content-between align-items-center border-bottom pb-2">
                        <label class="text-secondary mb-0">{{ $pregunta }}</label>
                        <select name="{{ $key }}" class="form-select w-25 text-center" required>
                            <option value="0">No</option>
                            <option value="1">Sí</option>
                        </select>
                    </div>
                    @endforeach

                    <!-- Sección 2: Preguntas Clínicas Complementarias -->
                    <hr class="my-4">
                    <h5 class="fw-bold mb-3 text-dark">
                        <i class="bi bi-heart-pulse text-danger me-1"></i> Factores Clínicos Complementarios:
                    </h5>

                    <!-- Síntomas de alarma -->
                    <div class="mb-3 d-flex justify-content-between align-items-center border-bottom pb-2">
                        <label class="text-secondary mb-0">¿La lesión pica, duele o ha sangrado?</label>
                        <select name="sintomas_alarma" class="form-select w-25 text-center" required>
                            <option value="0">No</option>
                            <option value="1">Sí</option>
                        </select>
                    </div>

                    <!-- Antecedentes familiares -->
                    <div class="mb-3 d-flex justify-content-between align-items-center border-bottom pb-2">
                        <label class="text-secondary mb-0">¿Tienes familiares de primer grado con historial de cáncer de piel?</label>
                        <select name="antecedentes_familiares" class="form-select w-25 text-center" required>
                            <option value="0">No</option>
                            <option value="1">Sí</option>
                        </select>
                    </div>

                    <!-- Ubicación anatómica -->
                    <div class="mb-3 d-flex justify-content-between align-items-center border-bottom pb-2">
                        <label class="text-secondary mb-0">¿Dónde se encuentra la lesión?</label>
                        <select name="ubicacion_anatomica" class="form-select w-50" required>
                            <option value="" disabled selected>Selecciona la ubicación</option>
                            <option value="Cabeza / Cuello">Cabeza / Cuello</option>
                            <option value="Torso / Espalda">Torso / Espalda</option>
                            <option value="Brazos / Manos">Brazos / Manos</option>
                            <option value="Piernas / Pies">Piernas / Pies</option>
                        </select>
                    </div>

                    <!-- Botón Rojo de Acción Principal -->
                    <button type="submit" class="btn btn-danger w-100 mt-4 py-2 fw-bold" style="background-color: #d32f2f; border-color: #d32f2f; border-radius: 8px;">
                        Obtener Resultado
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection