<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comisión - Pila {{ $comision->numero_formato ?? 'sin número' }}</title>

    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
        }
        .page {
            width: 1000px;
            margin: 0 auto;
            padding: 10px 20px;
        }
        .header-table,
        .block-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
        }
        .title {
            font-size: 18px;
            font-weight: bold;
            text-align: center;
        }
        .subtitle {
            font-size: 11px;
            text-align: center;
        }
        .right-info {
            text-align: right;
            font-size: 10px;
        }

        .section-title {
            background: #0b4f6c;
            color: #fff;
            font-weight: bold;
            text-align: left;
            padding: 3px 6px;
            margin-top: 10px;
            font-size: 11px;
        }

        .block-table th,
        .block-table td {
            border: 1px solid #000;
            padding: 2px 4px;
        }
        .block-table th {
            background: #e4eef5;
            font-weight: bold;
            text-align: center;
        }

        .no-border td {
            border: none !important;
        }

        .text-center { text-align: center; }
        .text-right  { text-align: right; }
        .uppercase   { text-transform: uppercase; }

        .signatures {
            margin-top: 18px;
            width: 100%;
        }
        .signatures td {
            text-align: center;
            padding-top: 25px;
            font-size: 10px;
        }
        .sign-line {
            border-top: 1px solid #000;
            width: 90%;
            margin: 0 auto 3px auto;
        }

        @media print {
            body {
                margin: 0;
            }
            .page {
                width: 100%;
                padding: 0 10mm;
            }
        }
    </style>
</head>
<body onload="window.print()">

<div class="page">

    {{-- ENCABEZADO PRINCIPAL --}}
    <table class="header-table">
        <tr>
            <td style="width: 30%;">
                {{-- Aquí puedes poner el logo real --}}
                {{-- <img src="{{ asset('images/logo-rivera.png') }}" style="max-width: 180px;"> --}}
                <div style="font-weight:bold; font-size:13px;">
                    RIVERA CONSTRUCCIONES S.A. DE C.V.
                </div>
                <div style="font-size:10px;">
                    CONSTRUYENDO LOS CIMIENTOS DE MÉXICO
                </div>
            </td>
            <td style="width: 40%;">
                <div class="title">FORMATO DE COMISIONES</div>
                <!-- <div class="subtitle">
                    No. Pila:
                    <strong>{{ $comision->pila->numero_pila ?? '––' }}</strong>
                </div> -->
            </td>
            <td style="width: 30%;" class="right-info">
                <div>JUSTO SIERRA NO 2643 COL LADRÓN DE GUEVARA</div>
                <div>GUADALAJARA, JALISCO, MÉXICO C.P. 44600</div>
                <div>TEL: (33) 3651-0741 3630-1056</div>
            </td>
        </tr>
    </table>

    {{-- DATOS DE CABECERA TIPO EXCEL --}}
    <table class="block-table" style="margin-top:8px;">
        <tr>
            <th style="width: 10%;">CLIENTE</th>
            <td style="width: 40%;">
                {{ $obra->cliente->nombre_comercial ?? $comision->cliente_nombre ?? '––' }}
            </td>
            <th style="width: 10%;">FECHA</th>
            <td style="width: 15%;">
                {{ $comision->fecha?->format('d-m-Y') ?? '––' }}
            </td>
            <th style="width: 10%;">No. PILA TRABAJADA</th>
            <td style="width: 15%;">
                {{ $comision->numero_formato ?? '––' }}
            </td>
        </tr>
        <tr>
            <th>OBRA</th>
            <td>{{ $obra->nombre ?? $obra->nombre_obra ?? $obra->clave_obra ?? '––' }}</td>
            <th>PERFORADORA</th>
            <td colspan="3">
                {{-- si quieres mostrar al perforador después, aquí va --}}
                {{ $maquinaFormato?->nombre_maquina ?? $maquinaFormato?->nombre ?? $maquinaFormato?->codigo ?? '––' }}
            </td>
        </tr>
        <tr>
            <th>UBICACIÓN</th>
            <td>{{ $obra->ubicacion ?? '––' }}</td>
            <th>RESIDENTE</th>
            <td colspan="3">
                @php $res = $comision->residente; @endphp
                {{ $res ? $res->Nombre . ' ' . $res->Apellidos : '––' }}
            </td>
        </tr>
    </table>

    {{-- SECCIÓN: HORARIO / PERSONAL --}}
    <div class="section-title">PERSONAL INVOLUCRADO</div>

    <table class="block-table">
        <thead>
            <tr>
                <th style="width: 35%;">PUESTO</th>
                <th>NOMBRE EMPLEADO</th>
            </tr>
        </thead>
        <tbody>
            @forelse($personalFormato as $pers)
                <tr>
                    <td class="text-center">
                        {{-- puedes poner aquí el rol si quieres --}}
                        {{ $pers->puesto ?? 'TRABAJADOR' }}
                    </td>
                    <td>
                        {{ $pers->empleado ?? 'N/D' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="text-center">
                        SIN REGISTROS DE PERSONAL
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">ETAPAS DEL TRABAJO</div>
    @php
        $nombresEtapa = ['perforacion' => 'Perforación', 'bentonita' => 'Bentonita', 'ademe' => 'Ademe', 'acero' => 'Colocación de acero', 'tuberia_tremi' => 'Tubería tremi', 'colado' => 'Colado'];
        $estadosEtapa = ['pendiente' => 'Pendiente', 'en_proceso' => 'En proceso', 'completada' => 'Completada', 'no_aplica' => 'No aplica'];
        $etapasFormato = $comision->etapas->filter(fn ($etapa) => $etapa->estado !== 'no_aplica');
    @endphp
    <table class="block-table">
        <thead><tr><th>ETAPA</th><th>ESTADO</th><th>FECHA INICIO</th><th>HORA INICIO</th><th>FECHA FIN</th><th>HORA FIN</th></tr></thead>
        <tbody>
        @forelse($etapasFormato as $etapa)
            <tr>
                <td>{{ $nombresEtapa[$etapa->etapa] ?? $etapa->etapa }}</td>
                <td class="text-center">{{ $estadosEtapa[$etapa->estado] ?? $etapa->estado }}</td>
                <td class="text-center">{{ $etapa->fecha_inicio ? \Carbon\Carbon::parse($etapa->fecha_inicio)->format('d/m/Y') : '––' }}</td>
                <td class="text-center">{{ $etapa->hora_inicio ? substr((string) $etapa->hora_inicio, 0, 5) : '––' }}</td>
                <td class="text-center">{{ $etapa->fecha_fin ? \Carbon\Carbon::parse($etapa->fecha_fin)->format('d/m/Y') : '––' }}</td>
                <td class="text-center">{{ $etapa->hora_fin ? substr((string) $etapa->hora_fin, 0, 5) : '––' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center">SIN ETAPAS REGISTRADAS</td></tr>
        @endforelse
        </tbody>
    </table>

    {{-- SECCIÓN: DETALLE DE PERFORACIÓN / DIÁMETROS --}}
    {{-- SECCIÓN: DETALLE DE PERFORACIÓN / DIÁMETROS + HORARIOS --}}
<div class="section-title">DETALLE DE PERFORACIÓN (DIÁMETROS, VOLÚMENES Y HORARIOS)</div>

@php
    // Emparejamos perforaciones con detalles por índice (mismo orden de guardado)
    $detalles      = $detallesFormato;
    $perforaciones = $perforacionesFormato;

    $totProf   = 0;
    $totMetros = 0;
    $totKg     = 0;
    $totBent   = 0;
    $totConc   = 0;
@endphp

<table class="block-table">
    <thead>
        <tr>
            <th>PILA</th>
            <th>INICIO</th>
            <th>TÉRMINO</th>
            <th>DIÁMETRO</th>
            <th>CANT</th>
            <th>PROF.</th>
            <th>METROS SUJETOS A COMISIÓN</th>
            <th>KG/ACERO</th>
            <th>VOL. BENTONITA</th>
            <th>VOL. CONCRETO</th>
            <th>ADICIONAL</th>
        </tr>
    </thead>
    <tbody>
        @forelse($detalles as $index => $det)
            @php
                $perf = $perforaciones[$index] ?? null;

                $totProf   += $det->profundidad ?? 0;
                $totMetros += $det->metros_sujetos_comision ?? 0;
                $totKg     += $det->kg_acero ?? 0;
                $totBent   += $det->vol_bentonita ?? 0;
                $totConc   += $det->vol_concreto ?? 0;
            @endphp
            <tr>
                {{-- Pila: código/tipo desde la cabecera (ajusta al mismo campo que usas en el show) --}}
                <td class="text-center">
                    <!-- {{ $comision->pila->codigo ?? $comision->pila->numero_pila ?? '––' }} -->
                    {{ optional($pilaFormato->catalogo ?? null)->codigo ?? optional($pilaFormato)->tipo ?? optional($pilaFormato)->numero_pila ?? 'N/D' }}

                </td>

                {{-- Horarios de perforación --}}
                <td class="text-center">
                    {{ $perf?->hora_inicio ?? $comision->etapas->firstWhere('etapa', 'perforacion')?->hora_inicio ?? '––' }}
                </td>
                <td class="text-center">
                    {{ $perf?->hora_termino ?? $comision->etapas->firstWhere('etapa', 'perforacion')?->hora_fin ?? '––' }}
                </td>

                {{-- Detalle de perforación --}}
                <td class="text-center">{{ $det->diametro ?? '––' }}</td>
                <td class="text-center">{{ $det->cantidad ?? '' }}</td>
                <td class="text-center">{{ $det->profundidad ?? '' }}</td>
                <td class="text-center">{{ $det->metros_sujetos_comision ?? '' }}</td>
                <td class="text-center">{{ $det->kg_acero ?? '' }}</td>
                <td class="text-center">{{ $det->vol_bentonita ?? '' }}</td>
                <td class="text-center">{{ $det->vol_concreto ?? '' }}</td>
                <td class="text-center">{{ $det->adicional ?? '' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="11" class="text-center">
                    SIN DETALLE DE PERFORACIÓN
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th class="text-right">TOTAL:</th>
            <td></td>
            <td></td>
            <td></td>
            <td></td>
            <td class="text-center">{{ $totProf ?: '' }}</td>
            <td class="text-center">{{ $totMetros ?: '' }}</td>
            <td class="text-center">{{ $totKg ?: '' }}</td>
            <td class="text-center">{{ $totBent ?: '' }}</td>
            <td class="text-center">{{ $totConc ?: '' }}</td>
            <td></td>
        </tr>
    </tfoot>
</table>

    {{-- OBSERVACIONES --}}
    <table class="block-table no-border" style="margin-top:4px;">
        <tr>
            <td style="border:1px solid #000; padding:3px 4px;">
                <strong>OBSERVACIONES:</strong><br>
                {{ $comision->observaciones ?: '––' }}
                @foreach($etapasFormato as $etapa)
                    @if(filled($etapa->observaciones))
                        <div><strong>{{ $nombresEtapa[$etapa->etapa] ?? $etapa->etapa }}:</strong> {{ $etapa->observaciones }}</div>
                    @endif
                @endforeach
            </td>
        </tr>
    </table>

    {{-- SECCIÓN: REPORTE DE PERFORACIÓN --}}
    @if($perforacionesFormato->isNotEmpty())
    <div class="section-title">REPORTE DE PERFORACIÓN</div>

    <table class="block-table">
        <thead>
            <tr>
                <th>INICIO</th>
                <th>TÉRMINO</th>
                <th>INFORMACIÓN PILA</th>
            </tr>
        </thead>
        <tbody>
            @forelse($perforacionesFormato as $perf)
                <tr>
                    <td class="text-center">{{ $perf->hora_inicio ?? '––' }}</td>
                    <td class="text-center">{{ $perf->hora_termino ?? '––' }}</td>
                    <td>{{ $perf->informacion_pila ?? '––' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-center">
                        SIN REPORTE DE PERFORACIÓN
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @endif

    {{-- FIRMAS --}}
    <table class="signatures">
        <tr>
            <td>
                <div class="sign-line"></div>
                OPERADOR
            </td>
            <td>
                <div class="sign-line"></div>
                RESIDENTE
            </td>
            <td>
                <div class="sign-line"></div>
                REPRESENTANTE DEL CLIENTE
            </td>
        </tr>
    </table>

</div> {{-- .page --}}

</body>
</html>
