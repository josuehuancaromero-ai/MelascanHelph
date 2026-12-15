@extends('layouts.panel')

@section('contenido_panel')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="m-0">Seguimiento — Historial de Evaluaciones</h2>
        <div class="btn-group">
            <a href="{{ route('formulario') }}" class="btn btn-primary">Nueva evaluación</a>
            <a href="{{ route('seguimiento.pdf') }}" class="btn btn-outline-secondary" target="_blank">Descargar PDF</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-7">
            <div class="card card-custom p-3">
                <h5 class="mb-3">Evolución del Nivel de Riesgo</h5>
                <div class="chart-container" style="min-height:420px; max-height:520px; position:relative;">
                    <canvas id="timelineChart"></canvas>
                </div>
                <div class="mt-2 text-muted small">Leyenda: <span class="fw-bold">Bajo</span> (verde) • <span class="fw-bold">Moderado</span> (naranja) • <span class="fw-bold">Alto</span> (rojo)</div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card card-custom p-3">
                <h5 class="mb-3">Resumen</h5>
                <ul class="list-group">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Evaluaciones totales
                        <span class="badge bg-primary rounded-pill">{{ $evaluaciones->count() }}</span>
                    </li>
                    @if($evaluaciones->count())
                    <li class="list-group-item">
                        Última evaluación
                        <div class="small text-muted">{{ $evaluaciones->last()->created_at->format('d M Y H:i') }}</div>
                        <div class="mt-1">Riesgo: <strong>{{ $evaluaciones->last()->nivel_riesgo }}</strong> — Puntaje: <strong>{{ $evaluaciones->last()->puntaje_total }}</strong></div>
                    </li>
                    @else
                    <li class="list-group-item text-muted">No hay evaluaciones todavía.</li>
                    @endif
                </ul>
            </div>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success mt-4" role="status">{{ session('status') }}</div>
    @endif

    <div class="card card-custom p-3 mt-4">
        <h5 class="mb-1">Seguimiento fotográfico de lesiones</h5>
        <p class="text-muted small">Sube fotos periódicas de la misma lesión para que tú y tu especialista puedan revisar su evolución.</p>
        @if ($evaluaciones->isNotEmpty())
            <form method="POST" action="{{ route('seguimiento.photos.store') }}" enctype="multipart/form-data" class="row g-3 align-items-end mb-4">
                @csrf
                <div class="col-lg-4">
                    <label class="form-label" for="evaluation_id">Lesión / evaluación inicial</label>
                    <select class="form-select @error('evaluation_id') is-invalid @enderror" id="evaluation_id" name="evaluation_id" required>
                        <option value="">Selecciona la evaluación</option>
                        @foreach ($evaluaciones as $evaluacion)
                            <option value="{{ $evaluacion->id }}" @selected(old('evaluation_id') == $evaluacion->id)>
                                {{ $evaluacion->created_at->format('d/m/Y') }} · {{ $evaluacion->ubicacion_anatomica ?: 'Ubicación no indicada' }} · Riesgo {{ $evaluacion->nivel_riesgo ?: 'sin clasificar' }}
                            </option>
                        @endforeach
                    </select>
                    @error('evaluation_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-lg-3">
                    <label class="form-label" for="evolution-photo">Fotografía</label>
                    <input class="form-control @error('photo') is-invalid @enderror" id="evolution-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" required>
                    <div class="form-text">JPG, PNG o WebP; máximo 10 MB.</div>
                    @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-lg-2">
                    <label class="form-label" for="photo-taken-at">Fecha de la foto</label>
                    <input class="form-control @error('taken_at') is-invalid @enderror" id="photo-taken-at" name="taken_at" type="date" value="{{ old('taken_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                    @error('taken_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-lg-2">
                    <label class="form-label" for="photo-caption">Nota (opcional)</label>
                    <input class="form-control @error('caption') is-invalid @enderror" id="photo-caption" name="caption" maxlength="1000" value="{{ old('caption') }}" placeholder="Cambios observados">
                    @error('caption')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-lg-1 d-grid">
                    <button class="btn btn-primary" type="submit">Subir</button>
                </div>
            </form>

            <div class="row g-3">
                @foreach ($evaluaciones as $evaluacion)
                    @if ($evaluacion->imagen_facial_path || $evaluacion->evolutionPhotos->isNotEmpty())
                        <div class="col-12">
                            <div class="border rounded-3 p-3">
                                <h6 class="fw-bold">Lesión: {{ $evaluacion->ubicacion_anatomica ?: 'Ubicación no indicada' }} · Evaluación {{ $evaluacion->created_at->format('d/m/Y') }}</h6>
                                <div class="d-flex flex-wrap gap-3">
                                    @if ($evaluacion->imagen_facial_path)
                                        <figure class="mb-0" style="width: min(100%, 220px)">
                                            <img src="{{ route('medical.evaluation.image.private', $evaluacion) }}" alt="Fotografía inicial de la lesión" class="img-thumbnail w-100" loading="lazy" style="height: 160px; object-fit: cover">
                                            <figcaption class="small text-muted mt-1">Foto inicial</figcaption>
                                        </figure>
                                    @endif
                                    @foreach ($evaluacion->evolutionPhotos as $photo)
                                        <figure class="mb-0" style="width: min(100%, 220px)">
                                            <img src="{{ route('medical.evolution-photo.image', $photo) }}" alt="Fotografía de evolución del {{ $photo->taken_at->format('d/m/Y') }}" class="img-thumbnail w-100" loading="lazy" style="height: 160px; object-fit: cover">
                                            <figcaption class="small text-muted mt-1">{{ $photo->taken_at->format('d/m/Y') }}{{ $photo->caption ? ' · '.$photo->caption : '' }}</figcaption>
                                        </figure>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @else
            <div class="alert alert-info mb-0">Completa primero una evaluación MELASCAN para vincular fotos de seguimiento a una lesión.</div>
        @endif
    </div>

    <div class="row mt-4">
        <div class="col-12">
            <div class="card card-custom p-3">
                <h5 class="mb-3">Historial detallado de respuestas</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Paciente</th>
                                <th>Puntaje</th>
                                <th>Nivel</th>
                                <th>Detalles</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($evaluaciones as $eval)
                            <tr>
                                <td>{{ $eval->created_at->format('d M Y H:i') }}</td>
                                <td>{{ $eval->nombre_paciente ?? '—' }}</td>
                                <td>{{ $eval->puntaje_total }}</td>
                                <td>
                                    @if($eval->nivel_riesgo === 'Alto')
                                        <span class="badge bg-danger">Alto</span>
                                    @elseif($eval->nivel_riesgo === 'Moderado')
                                        <span class="badge bg-warning text-dark">Moderado</span>
                                    @else
                                        <span class="badge bg-success">Bajo</span>
                                    @endif
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#det-{{ $eval->id }}">Ver</button>
                                </td>
                            </tr>
                            <tr class="collapse" id="det-{{ $eval->id }}">
                                <td colspan="5">
                                    <div class="small">
                                        <strong>Asimetría:</strong> {{ $eval->asimetria }} •
                                        <strong>Bordes:</strong> {{ $eval->bordes }} •
                                        <strong>Color:</strong> {{ $eval->color }} •
                                        <strong>Diámetro:</strong> {{ $eval->diametro }} •
                                        <strong>Evolución:</strong> {{ $eval->evolucion }}
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const labels = @json($labels);
    const dataValues = @json($values);

    const ctx = document.getElementById('timelineChart').getContext('2d');
    // Gradient
    const gradient = ctx.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(62,149,205,0.25)');
    gradient.addColorStop(1, 'rgba(62,149,205,0)');

    const pointColors = dataValues.map(v => v === 3 ? '#f44336' : v === 2 ? '#ff9800' : '#4caf50');

    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Nivel de riesgo',
                data: dataValues,
                fill: true,
                backgroundColor: gradient,
                borderColor: '#3e95cd',
                borderWidth: 2,
                tension: 0.4,
                pointRadius: 6,
                pointHoverRadius: 8,
                pointBackgroundColor: pointColors,
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            layout: {
                padding: { top: 12, right: 12, bottom: 10, left: 10 }
            },
            scales: {
                y: {
                    ticks: { stepSize: 1, callback: v => v === 1 ? 'Bajo' : v === 2 ? 'Moderado' : v === 3 ? 'Alto' : v },
                    suggestedMin: 0,
                    suggestedMax: 3,
                },
                x: { ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            const map = {1:'Bajo',2:'Moderado',3:'Alto'};
                            return map[ctx.parsed.y] || ctx.parsed.y;
                        }
                    }
                }
            },
            interaction: { mode: 'nearest', axis: 'x', intersect: false },
            animation: { duration: 600 }
        }
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
@endpush

@endsection
