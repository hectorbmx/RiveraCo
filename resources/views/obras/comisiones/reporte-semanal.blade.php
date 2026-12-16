<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comisiones semanales - {{ $obra->nombre }}</title>
    <style>
        body { font: 11px Arial, sans-serif; color: #111; margin: 16px; }
        h1 { font-size: 17px; margin: 0 0 8px; }
        .cabecera { display: flex; justify-content: space-between; gap: 20px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #555; padding: 4px; }
        thead th, .equipo { background: #243047; color: white; }
        .equipo { font-weight: bold; }
        .numero { text-align: right; white-space: nowrap; }
        .aviso { font-size: 10px; margin-top: 10px; }
        @media print { @page { size: landscape; margin: 10mm; } body { margin: 0; } thead { display: table-header-group; } tr { break-inside: avoid; } }
    </style>
</head>
<body onload="window.print()">
    <h1>RIVERA CONSTRUCCIONES · COMISIONES SEMANALES</h1>
    <div class="cabecera">
        <div><strong>Obra:</strong> {{ $obra->nombre ?? '––' }}<br><strong>Ubicación:</strong> {{ $obra->ubicacion ?? '––' }}<br><strong>Cliente:</strong> {{ $obra->cliente?->nombre_comercial ?? '––' }}</div>
        <div><strong>No. de obra:</strong> {{ $obra->clave_obra ?? '––' }}<br><strong>Periodo:</strong> {{ $inicio->format('d/m/Y') }} al {{ $fin->format('d/m/Y') }}<br><strong>Comisiones completas:</strong> {{ $totalComisiones }}</div>
    </div>
    <table>
        <thead><tr><th>Nombre / puesto</th><th>Unidad</th>@foreach(range(0, 6) as $dia)<th>{{ ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'][$dia] }}<br>{{ $inicio->addDays($dia)->format('d/m') }}</th>@endforeach<th>Suma</th><th>P.U.</th><th>Subtotal</th><th>Total empleado</th></tr></thead>
        <tbody>
        @php
            $equipoAnterior = null; $totalCalculado = 0; $sinTarifa = false;
            $porEmpleado = collect($filas)->groupBy(fn ($fila) => $fila['equipo_id'].'|'.$fila['empleado_id']);
        @endphp
        @forelse($filas as $fila)
            @if($equipoAnterior !== $fila['equipo_id'])
                <tr><td colspan="13" class="equipo">{{ $fila['equipo'] }}</td></tr>
                @php $equipoAnterior = $fila['equipo_id']; @endphp
            @endif
            @php $cantidad = array_sum($fila['dias']); $importe = $fila['tarifa'] === null ? null : $cantidad * $fila['tarifa']; $sinTarifa = $sinTarifa || $fila['tarifa'] === null; $totalCalculado += $importe ?? 0; @endphp
            @php
                $claveEmpleado = $fila['equipo_id'].'|'.$fila['empleado_id'];
                $siguiente = $filas[$loop->index + 1] ?? null;
                $ultimoEmpleado = ! $siguiente || $claveEmpleado !== $siguiente['equipo_id'].'|'.$siguiente['empleado_id'];
                $itemsEmpleado = $porEmpleado[$claveEmpleado];
                $incompleto = $itemsEmpleado->contains(fn ($item) => $item['tarifa'] === null);
                $totalEmpleado = $itemsEmpleado->sum(fn ($item) => array_sum($item['dias']) * ($item['tarifa'] ?? 0));
            @endphp
            <tr><td>{{ $fila['empleado'] }}<br><small>{{ $fila['rol'] }}</small></td><td>{{ $fila['concepto'] }}</td>
                @foreach($fila['dias'] as $valor)<td class="numero">{{ $valor != 0 ? number_format($valor, 2) : '–' }}</td>@endforeach
                <td class="numero">{{ number_format($cantidad, 2) }}</td><td class="numero">{{ $fila['tarifa'] === null ? 'Sin tarifa' : '$'.number_format($fila['tarifa'], 2) }}</td><td class="numero">{{ $importe === null ? 'Pendiente' : '$'.number_format($importe, 2) }}</td><td class="numero">{{ $ultimoEmpleado ? ($incompleto ? 'Parcial ' : '').'$'.number_format($totalEmpleado, 2) : '' }}</td></tr>
        @empty
            <tr><td colspan="13">No hay comisiones completas con personal y conceptos registrados en esta semana.</td></tr>
        @endforelse
        </tbody>
        @if(count($filas))<tfoot><tr><th colspan="12" class="numero">{{ $sinTarifa ? 'TOTAL CALCULADO PARCIAL' : 'TOTAL CALCULADO' }}</th><th class="numero">${{ number_format($totalCalculado, 2) }}</th></tr></tfoot>@endif
    </table>
    <p class="aviso">Incluye únicamente comisiones completas, agrupadas por la fecha de la comisión. Las tarifas son las consultadas actualmente en el tarifario de cada comisión; el reporte no es un cierre de nómina. Las filas sin tarifa quedan pendientes de cálculo. Las horas extra solo aparecen cuando están registradas en el esquema anterior de comisiones.</p>
</body>
</html>
