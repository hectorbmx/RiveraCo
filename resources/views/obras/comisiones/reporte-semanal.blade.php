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
        .empleado { vertical-align: middle; }
        .numero { text-align: right; white-space: nowrap; }
        .aviso { font-size: 10px; margin-top: 10px; }
        @media print { @page { size: landscape; margin: 10mm; } body { margin: 0; } thead { display: table-header-group; } tr { break-inside: avoid; } }
    </style>
</head>
<body onload="window.print()">
    <h1>RIVERA CONSTRUCCIONES · COMISIONES SEMANALES</h1>
    <div class="cabecera">
        <div><strong>Obra:</strong> {{ $obra->nombre ?? '––' }}<br><strong>Ubicación:</strong> {{ $obra->ubicacion ?? '––' }}<br><strong>Cliente:</strong> {{ $obra->cliente?->nombre_comercial ?? '––' }}</div>
        <div><strong>No. de obra:</strong> {{ $obra->clave_obra ?? '––' }}<br><strong>Semana trabajada:</strong> {{ $inicio->format('d/m/Y') }} al {{ $fin->format('d/m/Y') }}<br><strong>Semana de pago:</strong> {{ $pagoInicio->format('d/m/Y') }} al {{ $pagoFin->format('d/m/Y') }}<br><strong>Comisiones completas:</strong> {{ $totalComisiones }}</div>
    </div>
    <table>
        <thead><tr><th>Nombre / puesto</th><th>Unidad</th>@foreach(range(0, 6) as $dia)<th>{{ ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'][$dia] }}<br>{{ $inicio->addDays($dia)->format('d/m') }}</th>@endforeach<th>Suma</th><th>P.U.</th><th>Subtotal</th><th>Subtotal empleado / equipo</th></tr></thead>
        <tbody>
        @php
            $extrasPorEmpleado = collect($extras)->keyBy('empleado_id');
            $extrasAsignados = [];
            $filas = collect($filas)->groupBy(fn ($fila) => $fila['equipo_id'].'|'.$fila['empleado_id'])->flatMap(function ($grupo) use ($extrasPorEmpleado, &$extrasAsignados) {
                $base = $grupo->first();
                $id = $base['empleado_id'];
                if (isset($extrasAsignados[$id])) return $grupo;
                $extrasAsignados[$id] = true;
                $extra = $extrasPorEmpleado->get($id);
                return $grupo->push(array_merge($base, [
                    'concepto' => 'Tiempo extra', 'es_extra' => true,
                    'dias' => $extra['dias'] ?? array_fill(0, 7, null),
                    'tarifa' => $extra['tarifa'] ?? null,
                    'extra_pendiente' => ! $extra || $extra['incompleta'],
                    'sin_movimiento' => false,
                ]));
            })->values()->all();
            $equipoAnterior = null; $totalCalculado = 0; $sinTarifa = false;
            $porEmpleado = collect($filas)->groupBy(fn ($fila) => $fila['equipo_id'].'|'.$fila['empleado_id']);
            $resumenEmpleados = [];
        @endphp
        @forelse($filas as $fila)
            @if($equipoAnterior !== $fila['equipo_id'])
                <tr><td colspan="13" class="equipo">{{ $fila['equipo'] }}</td></tr>
                @php $equipoAnterior = $fila['equipo_id']; @endphp
            @endif
            @php
                $sinMovimiento = $fila['sin_movimiento'] ?? false;
                $esExtra = $fila['es_extra'] ?? false;
                $pendiente = ($fila['extra_pendiente'] ?? false) || (! $sinMovimiento && $fila['tarifa'] === null && (! $esExtra || array_sum($fila['dias']) > 0));
                $cantidad = array_sum($fila['dias']); $importe = $sinMovimiento || ($fila['tarifa'] === null && (! $esExtra || $cantidad > 0)) ? null : round($cantidad * ($fila['tarifa'] ?? 0), 2);
                $sinTarifa = $sinTarifa || $pendiente; $totalCalculado += $importe ?? 0;
                $idResumen = $fila['empleado_id'];
                $resumenEmpleados[$idResumen] ??= ['nombre' => $fila['empleado'], 'comisiones' => 0, 'parcial' => false, 'extra' => null];
                if (! $esExtra) $resumenEmpleados[$idResumen]['comisiones'] += $importe ?? 0;
                $resumenEmpleados[$idResumen]['parcial'] = $resumenEmpleados[$idResumen]['parcial'] || $pendiente;
            @endphp
            @php
                $claveEmpleado = $fila['equipo_id'].'|'.$fila['empleado_id'];
                $anterior = $filas[$loop->index - 1] ?? null;
                $primerEmpleado = ! $anterior || $claveEmpleado !== $anterior['equipo_id'].'|'.$anterior['empleado_id'];
                $siguiente = $filas[$loop->index + 1] ?? null;
                $ultimoEmpleado = ! $siguiente || $claveEmpleado !== $siguiente['equipo_id'].'|'.$siguiente['empleado_id'];
                $itemsEmpleado = $porEmpleado[$claveEmpleado];
                $incompleto = $itemsEmpleado->contains(fn ($item) => ($item['extra_pendiente'] ?? false) || (! ($item['sin_movimiento'] ?? false) && $item['tarifa'] === null && (! ($item['es_extra'] ?? false) || array_sum($item['dias']) > 0)));
                $totalEmpleado = $itemsEmpleado->sum(fn ($item) => round(array_sum($item['dias']) * ($item['tarifa'] ?? 0), 2));
            @endphp
            <tr>@if($primerEmpleado)<td class="empleado" rowspan="{{ $itemsEmpleado->count() }}">{{ $fila['empleado'] }}<br><small>{{ $itemsEmpleado->pluck('rol')->unique()->join(', ') }}</small></td>@endif<td>{{ $fila['concepto'] }}</td>
                @foreach($fila['dias'] as $valor)<td class="numero">{{ $valor !== null && $valor != 0 ? number_format($valor, 2) : '–' }}</td>@endforeach
                <td class="numero">{{ $sinMovimiento ? '–' : number_format($cantidad, 2).(($fila['extra_pendiente'] ?? false) ? ' *' : '') }}</td><td class="numero">{{ $sinMovimiento ? '–' : ($fila['tarifa'] === null ? ($esExtra && $cantidad == 0 ? '–' : 'Sin tarifa') : '$'.number_format($fila['tarifa'], 2)) }}</td><td class="numero">{{ $sinMovimiento ? '–' : ($importe === null ? 'Pendiente' : (($fila['extra_pendiente'] ?? false) ? 'Parcial ' : '').'$'.number_format($importe, 2)) }}</td><td class="numero">{{ $ultimoEmpleado ? ($incompleto ? 'Parcial ' : '').'$'.number_format($totalEmpleado, 2) : '' }}</td></tr>
        @empty
            <tr><td colspan="13">No hay comisiones completas con personal y conceptos registrados en esta semana.</td></tr>
        @endforelse
        </tbody>
        @if(count($filas))<tfoot><tr><th colspan="12" class="numero">{{ $sinTarifa ? 'TOTAL COMISIONES Y HORAS EXTRA PARCIAL' : 'TOTAL COMISIONES Y HORAS EXTRA' }}</th><th class="numero">${{ number_format($totalCalculado, 2) }}</th></tr></tfoot>@endif
    </table>
    <h2>Horas extra por empleado</h2>
    <table>
        <thead><tr><th>Empleado</th>@foreach(range(0, 6) as $dia)<th>{{ ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'][$dia] }}<br>{{ $inicio->addDays($dia)->format('d/m') }}</th>@endforeach<th>Horas</th><th>Tarifa</th><th>Importe</th></tr></thead>
        <tbody>
        @forelse($extras as $extra)
            @php
                $horas = array_sum(array_filter($extra['dias'], fn ($valor) => $valor !== null));
                $extraPendiente = $extra['incompleta'] || ($horas > 0 && $extra['tarifa'] === null);
                $importeExtra = $extra['tarifa'] === null ? ($horas == 0 && ! $extra['incompleta'] ? 0 : null) : round($horas * $extra['tarifa'], 2);
                $idResumen = $extra['empleado_id'];
                $resumenEmpleados[$idResumen] ??= ['nombre' => $extra['empleado'], 'comisiones' => 0, 'parcial' => false, 'extra' => null];
                $resumenEmpleados[$idResumen]['extra'] = $importeExtra;
                $resumenEmpleados[$idResumen]['parcial'] = $resumenEmpleados[$idResumen]['parcial'] || $extraPendiente;
            @endphp
            <tr><td>{{ $extra['empleado'] }}</td>@foreach($extra['dias'] as $valor)<td class="numero">{{ $valor === null ? '–' : number_format($valor, 2) }}</td>@endforeach
                <td class="numero">{{ number_format($horas, 2) }}{{ $extra['incompleta'] ? ' *' : '' }}</td>
                <td class="numero">{{ $extra['tarifa'] === null ? ($horas > 0 ? 'Pendiente' : '–') : '$'.number_format($extra['tarifa'], 2) }}</td>
                <td class="numero">{{ $importeExtra === null ? 'Pendiente' : ($extraPendiente ? 'Parcial ' : '').'$'.number_format($importeExtra, 2) }}</td></tr>
        @empty
            <tr><td colspan="11">No hay asistencias registradas en esta semana.</td></tr>
        @endforelse
        </tbody>
    </table>
    <h2>Resumen por empleado</h2>
    <table><thead><tr><th>Empleado</th><th>Comisiones</th><th>Horas extra</th><th>Total</th></tr></thead><tbody>
        @forelse($resumenEmpleados as $resumen)
            <tr><td>{{ $resumen['nombre'] }}</td><td class="numero">${{ number_format($resumen['comisiones'], 2) }}</td>
                <td class="numero">{{ $resumen['extra'] === null ? 'Pendiente' : '$'.number_format($resumen['extra'], 2) }}</td>
                <td class="numero">{{ ($resumen['parcial'] || $resumen['extra'] === null ? 'Parcial ' : '').'$'.number_format($resumen['comisiones'] + ($resumen['extra'] ?? 0), 2) }}</td></tr>
        @empty <tr><td colspan="4">Sin movimientos.</td></tr> @endforelse
    </tbody></table>
    <p class="aviso">Comisiones completas por fecha de comisión. Las horas extra incluyen el tiempo posterior a 8 horas y una hora adicional cuando se registra que no comió; * indica asistencia no registrada o entrada o salida incompleta. Para evitar duplicados, las horas extra se incluyen una sola vez por empleado cuando participa en varios equipos. Se usa la tarifa existente cuando es única; una tarifa ausente o ambigua queda pendiente. Las tarifas pueden cambiar y este reporte no constituye un cierre de nómina.</p>
</body>
</html>
