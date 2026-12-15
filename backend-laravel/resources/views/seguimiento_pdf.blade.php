<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Seguimiento PDF</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #ddd; padding: 6px; }
        th { background: #f4f4f4; }
        .badge { padding: 4px 6px; border-radius: 4px; color: #fff; }
        .bajo { background: #4caf50; }
        .mod { background: #ff9800; color: #000; }
        .alto { background: #f44336; }
    </style>
    </head>
<body>
    <div class="header">
        <h3>Historial de Seguimiento</h3>
        <div class="small">Generado: {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Paciente</th>
                <th>Puntaje</th>
                <th>Nivel</th>
                <th>Detalles (A,B,C,D,E)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($evaluaciones as $e)
            <tr>
                <td>{{ $e->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $e->nombre_paciente ?? '—' }}</td>
                <td>{{ $e->puntaje_total }}</td>
                <td>
                    @if($e->nivel_riesgo === 'Alto')
                        <span class="badge alto">Alto</span>
                    @elseif($e->nivel_riesgo === 'Moderado')
                        <span class="badge mod">Moderado</span>
                    @else
                        <span class="badge bajo">Bajo</span>
                    @endif
                </td>
                <td>A:{{ $e->asimetria }} B:{{ $e->bordes }} C:{{ $e->color }} D:{{ $e->diametro }} E:{{ $e->evolucion }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>
