<?php

namespace App\Http\Controllers\Nomina;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\NominaCorrida;
use App\Models\NominaRecibo;
use App\Models\NominaReciboComision;
use App\Models\NominaListaRaya;
use App\Models\Empleado;
use App\Models\GiraldaHoraExtra;
use Carbon\Carbon;
use App\Services\Nomina\ListaRayaResolver;
use App\Services\Nomina\CostoSueldoObraService;
use App\Services\Nomina\LiquidacionSemanalObraService;
use Carbon\CarbonImmutable;


class NominaCorridaController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'desde' => 'required|date',
            'hasta' => 'required|date|after_or_equal:desde',
            'tipo'  => 'required|in:semanal,quincenal,mensual',
        ]);

        $desde = Carbon::parse($request->desde)->startOfDay();
        $hasta = Carbon::parse($request->hasta)->startOfDay();
        $tipo  = $request->tipo;

        [$periodoLabel, $fechaPago] = $this->buildPeriodoLabelYFechaPago($tipo, $desde, $hasta);

        $existe = NominaCorrida::where([
            'fecha_inicio' => $desde->toDateString(),
            'fecha_fin'    => $hasta->toDateString(),
            'tipo_pago'    => $tipo,
        ])->whereIn('status', ['abierta', 'cerrada', 'pagada'])
          ->exists();

        if ($existe) {
            return back()->with('error', 'Ya existe una corrida con esos parametros.');
        }

        $corrida = NominaCorrida::create([
            'tipo_pago'     => $tipo,
            'subtipo'       => null,
            'periodo_label' => $periodoLabel,
            'fecha_inicio'  => $desde->toDateString(),
            'fecha_fin'     => $hasta->toDateString(),
            'fecha_pago'    => $fechaPago?->toDateString(),
            'status'        => 'abierta',
            'notas'         => null,
            'created_by'    => auth()->id(),
        ]);

        return redirect()
            ->route('nomina.corridas.show', $corrida)
            ->with('success', "Corrida generada: {$corrida->periodo_label}");
    }

    /**
     * Genera periodo_label y fecha_pago sugerida.
     */
    private function buildPeriodoLabelYFechaPago(string $tipo, Carbon $desde, Carbon $hasta): array
    {
        $mesCorto = [
            1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',
            7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'
        ];

        if ($tipo === 'semanal') {
            $week = (int) $desde->isoWeek();
            $year = (int) $desde->isoWeekYear();
            $label = sprintf(
                'Semana %02d %d (%02d-%02d %s)',
                $week, $year,
                (int)$desde->day, (int)$hasta->day,
                $mesCorto[(int)$hasta->month]
            );
            $fechaPago = $hasta->copy();
            return [$label, $fechaPago];
        }

        if ($tipo === 'quincenal') {
            $year = (int) $hasta->year;
            $month = (int) $hasta->month;
            $q = ($desde->day <= 15 && $hasta->day <= 15) ? 1 : 2;
            $label = sprintf(
                'Quincena %d %s %d (%02d-%02d)',
                $q, $mesCorto[$month], $year,
                (int)$desde->day, (int)$hasta->day
            );
            $fechaPago = $q === 1
                ? Carbon::create($year, $month, 15)
                : $hasta->copy();
            return [$label, $fechaPago];
        }

        // mensual
        $year = (int) $hasta->year;
        $month = (int) $hasta->month;
        $label = sprintf('Mensual %s %d', $mesCorto[$month], $year);
        $fechaPago = $hasta->copy();
        return [$label, $fechaPago];
    }

    // Mostrar una corrida despues de haber sido creada
    public function show(NominaCorrida $corrida)
    {
        $corrida->load(['creador', 'cerrador', 'pagadoPor', 'recibos.empleado', 'recibos.obra', 'recibos.listaRaya', 'recibos.pagosExtra']);

        $totales = $this->totalesRecibos($corrida);
        $totalBruto = $totales['total_bruto'];
        $totalDeducciones = $totales['total_deducciones'];
        $totalInfonavit = $corrida->recibos->sum('infonavit_legacy');
        $totalNeto = $totales['total_neto'];
        $totalHorasExtra = (float) $corrida->recibos->sum('horas_extra');
        $totalEmpleados = $totales['total_empleados'];

        $obras = \App\Models\Obra::query()
            ->where('estatus_nuevo', '!=', \App\Models\Obra::ESTATUS_CANCELADA)
            ->orderBy('clave_obra')
            ->get(['id','clave_obra','nombre']);

        return view('nomina.corridas.show', compact(
            'corrida','totalBruto','totalDeducciones','totalInfonavit','totalNeto','totalHorasExtra','totalEmpleados','obras'
        ));
    }

    private function totalesRecibos(NominaCorrida $corrida): array
    {
        $totalBruto = $totalDeducciones = $totalNeto = 0.0;
        $empleados = 0;

        foreach ($corrida->recibos as $recibo) {
            $bruto = $recibo->brutoConExtras((float) $recibo->pagosExtra->sum('monto'));
            $deducciones = $recibo->deduccionesParaNeto();
            $neto = max(0, $bruto - $deducciones);
            $totalBruto += $bruto;
            $totalDeducciones += $deducciones;
            $totalNeto += $neto;
            $empleados += (int) ($neto > 0);
        }

        return [
            'total_bruto' => $totalBruto,
            'total_deducciones' => $totalDeducciones,
            'total_neto' => $totalNeto,
            'total_empleados' => $empleados ?: $corrida->recibos->count(),
        ];
    }

    public function imprimir(NominaCorrida $corrida)
    {
        $corrida->load([
            'recibos.empleado',
            'recibos.obra',
            'recibos.listaRaya',
            'recibos.pagosExtra',
        ]);

        $listasRaya = $this->buildListasRayaParaImpresion($corrida);

        return view('nomina.corridas.print', compact('corrida', 'listasRaya'));
    }

    private function resolveListaRayaParaRecibo(?int $obraId, ?Empleado $empleado, ListaRayaResolver $listaRayaResolver)
    {
        if ($obraId) {
            $listaPorObra = $listaRayaResolver->resolverParaObra($obraId);

            if ($listaPorObra) {
                return $listaPorObra;
            }
        }

        return $empleado ? $listaRayaResolver->resolverParaEmpleado($empleado) : null;
    }
    private function buildListasRayaParaImpresion(NominaCorrida $corrida)
    {
        $tipoOrden = [
            NominaListaRaya::TIPO_OBRA => 10,
            NominaListaRaya::TIPO_ALMACEN => 20,
            NominaListaRaya::TIPO_OFICINA => 30,
            NominaListaRaya::TIPO_OPERATIVA => 40,
            NominaListaRaya::TIPO_AREA => 50,
        ];

        return $corrida->recibos
            ->map(function ($recibo) {
                $bruto = $recibo->brutoConExtras((float) $recibo->pagosExtra->sum('monto'));
                $deducciones = $recibo->deduccionesParaNeto();

                $recibo->print_bruto = $bruto;
                $recibo->print_deducciones = $deducciones;
                $recibo->print_neto = max(0, $bruto - $deducciones);

                return $recibo;
            })
            ->groupBy(function ($recibo) {
                return ($recibo->lista_raya_id ?: 'sin-id') . '|' . ($recibo->lista_raya_nombre ?: 'Sin clasificar');
            })
            ->map(function ($recibos) use ($tipoOrden) {
                $primero = $recibos->first();
                $tipo = $primero->lista_raya_tipo ?: NominaListaRaya::TIPO_OPERATIVA;
                $nombre = $primero->lista_raya_nombre ?: 'Sin clasificar';

                return (object) [
                    'lista_raya_id' => $primero->lista_raya_id,
                    'nombre' => $nombre,
                    'tipo' => $tipo,
                    'orden_tipo' => $nombre === 'Sin clasificar' ? 999 : ($tipoOrden[$tipo] ?? 900),
                    'recibos' => $recibos->sortBy(fn ($recibo) => trim(($recibo->empleado?->Nombre ?? '') . ' ' . ($recibo->empleado?->Apellidos ?? '')))->values(),
                    'total_empleados' => $recibos->count(),
                    'total_bruto' => $recibos->sum('print_bruto'),
                    'total_deducciones' => $recibos->sum('print_deducciones'),
                    'total_neto' => $recibos->sum('print_neto'),
                ];
            })
            ->sortBy([
                ['orden_tipo', 'asc'],
                ['nombre', 'asc'],
            ])
            ->values();
    }

    // Generar recibos base para la corrida
    public function generarRecibos(Request $request, NominaCorrida $corrida, ListaRayaResolver $listaRayaResolver)
    {
        if (($corrida->status ?? null) !== 'abierta') {
            return back()->with('error', 'Solo puedes generar recibos cuando la corrida esta ABIERTA.');
        }

        $sueldoTipo = match ($corrida->tipo_pago) {
            'semanal'   => 1,
            'quincenal' => 2,
            'mensual'   => 3,
            default     => null,
        };

        $listaRayaResolver->syncObrasVivas();

        $queryEmpleados = Empleado::query()
            ->where('Estatus', 1);

        $queryEmpleados->with('obraActiva');

        if (!is_null($sueldoTipo)) {
            $queryEmpleados->where('Sueldo_tipo', $sueldoTipo);
        }

        $empleadoIds = $request->input('empleado_ids');
        if (is_array($empleadoIds) && count($empleadoIds) > 0) {
            $queryEmpleados->whereIn('id_Empleado', $empleadoIds);
        }

        $empleados = $queryEmpleados->get();

        if ($empleados->isEmpty()) {
            return back()->with('error', 'No hay empleados para generar recibos con ese tipo de pago/estatus.');
        }

        $fechaInicio = Carbon::parse($corrida->fecha_inicio)->startOfDay();
        $fechaFin    = Carbon::parse($corrida->fecha_fin)->endOfDay();
        $esSemanalObra = $corrida->tipo_pago === 'semanal' && config('nomina.liquidacion_semanal_obra', false);
        $inicioVariable = CarbonImmutable::parse($corrida->fecha_inicio)->subWeek()->startOfDay();
        $finVariable = $inicioVariable->addDays(6)->endOfDay();
        if ($esSemanalObra && ($fechaInicio->dayOfWeekIso !== 1 || $fechaInicio->diffInDays($fechaFin->copy()->startOfDay()) !== 6)) {
            throw ValidationException::withMessages(['nomina' => 'La nómina semanal de obra debe abarcar de lunes a domingo.']);
        }
        $liquidacionesObra = $esSemanalObra
            ? app(LiquidacionSemanalObraService::class)->calcular($inicioVariable, $empleados->pluck('id_Empleado')->all())
            : [];
        $comisionFechaCol = 'fecha';

        $comisionesDetalle = DB::table('comision_personal as cp')
            ->join('obra_empleado as oe', 'oe.id', '=', 'cp.obra_empleado_id')
            ->join('comisiones as c', 'c.id', '=', 'cp.comision_id')
            ->leftJoin('nomina_recibo_comisiones as nrc', function ($join) use ($corrida) {
                $join->on('nrc.comision_personal_id', '=', 'cp.id')
                    ->where('nrc.corrida_id', '!=', $corrida->id);
            })
            ->whereNull('nrc.id')
            ->whereBetween("c.$comisionFechaCol", [$fechaInicio, $fechaFin])
            ->selectRaw('
                cp.id as comision_personal_id,
                cp.comision_id,
                cp.rol_id,
                oe.empleado_id as empleado_id,
                oe.obra_id as obra_id,
                c.fecha as fecha_comision,
                c.tarifario_id,
                c.trabajo_id,
                COALESCE(cp.importe_comision,0) as importe_comision,
                COALESCE(cp.tiempo_extra,0) as tiempo_extra,
                cp.rol as rol
            ')
            ->get();

        $tarifarioIds = $comisionesDetalle->pluck('tarifario_id')->filter()->unique()->values();
        $rolIds = $comisionesDetalle->pluck('rol_id')->filter()->unique()->values();

        $tarifasHoraExtra = collect();
        if ($tarifarioIds->isNotEmpty() && $rolIds->isNotEmpty()) {
            $tarifasHoraExtra = DB::table('comision_tarifario_detalles')
                ->whereIn('tarifario_id', $tarifarioIds)
                ->whereIn('rol_id', $rolIds)
                ->where('concepto', 'hora_extra')
                ->where('variable_origen', 'tiempo_extra')
                ->where('activo', 1)
                ->get(['tarifario_id', 'trabajo_id', 'rol_id', 'tarifa'])
                ->groupBy(fn ($tarifa) => ((int) $tarifa->tarifario_id).'|'.((int) $tarifa->rol_id));
        }

        $comisionesDetalle = $comisionesDetalle->map(function ($comision) use ($tarifasHoraExtra) {
            $tarifaKey = ((int) ($comision->tarifario_id ?? 0)).'|'.((int) ($comision->rol_id ?? 0));
            $tarifasRol = $tarifasHoraExtra->get($tarifaKey, collect());
            $trabajoId = (int) ($comision->trabajo_id ?? 0);
            $tarifa = $tarifasRol->first(fn ($row) => (int) ($row->trabajo_id ?? 0) === $trabajoId)
                ?? $tarifasRol->first();

            $tarifaHoraExtra = (float) ($tarifa->tarifa ?? 0);
            $horasExtraCantidad = (float) ($comision->tiempo_extra ?? 0);
            $horasExtraMonto = round($horasExtraCantidad * $tarifaHoraExtra, 2);
            $importeTotal = (float) ($comision->importe_comision ?? 0);
            $produccionMonto = max(0, round($importeTotal - $horasExtraMonto, 2));

            $comision->horas_extra_cantidad = $horasExtraCantidad;
            $comision->tarifa_hora_extra_snapshot = $tarifaHoraExtra;
            $comision->horas_extra_monto = $horasExtraMonto;
            $comision->produccion_monto = $produccionMonto;

            return $comision;
        })->groupBy('empleado_id');

        $comisiones = $comisionesDetalle->map(function ($items) {
            return (object) [
                'obra_id' => $items->pluck('obra_id')->filter()->last(),
                'comisiones_monto' => $items->sum('produccion_monto'),
                'horas_extra' => $items->sum('horas_extra_monto'),
            ];
        });
        $horasExtraGiralda = $this->calcularHorasExtraGiraldaPorEmpleado($fechaInicio, $fechaFin, $empleados);

        $creados = 0;
        $actualizados = 0;

        DB::transaction(function () use ($corrida, $empleados, $comisiones, $comisionesDetalle, $horasExtraGiralda, $listaRayaResolver, $esSemanalObra, $liquidacionesObra, $inicioVariable, $finVariable, &$creados, &$actualizados) {
            $corrida = $this->bloquearCorridaAbierta($corrida);

            foreach ($empleados as $emp) {
                $sueldoImss   = (float)($emp->Sueldo ?? $emp->sueldo ?? 0);
                $complemento  = (float)($emp->Complemento ?? $emp->complemento ?? 0);
                $sueldoReal   = (float)($emp->Sueldo_real ?? $emp->sueldo_real ?? $emp->SueldoReal ?? 0);

                $base = $sueldoReal > 0 ? $sueldoReal : ($sueldoImss + $complemento);
                if ($sueldoReal <= 0) {
                    $sueldoReal = $sueldoImss + $complemento;
                }

                $infonavitEmpleado = (float)($emp->Infonavit ?? $emp->infonavit ?? 0);

                $cx = $comisiones->get($emp->id_Empleado);
                $liquidacion = $liquidacionesObra[$emp->id_Empleado] ?? null;
                $heGiralda = $horasExtraGiralda->get($emp->id_Empleado);
                $comisionesMonto = $esSemanalObra ? (float) ($liquidacion['comisiones'] ?? 0) : (float)($cx->comisiones_monto ?? 0);
                $horasExtraComisiones = $esSemanalObra ? (float) ($liquidacion['horas_extra'] ?? 0) : (float)($cx->horas_extra ?? 0);
                $horasExtraGiraldaMonto = (float)($heGiralda->monto ?? 0);
                $horasExtra = $horasExtraComisiones + $horasExtraGiraldaMonto;
                $obraPorComision = $esSemanalObra ? ($liquidacion['detalle'][0]['obra_id'] ?? null) : ($cx->obra_id ?? null);

                $obraActiva = null;
                if ($emp->relationLoaded('obraActiva') && $emp->obraActiva && $emp->obraActiva->count() > 0) {
                    $obraActiva = $emp->obraActiva->first();
                }
                $obraIdFinal = $obraPorComision ?: ($obraActiva?->id);
                $listaRaya = $this->resolveListaRayaParaRecibo($obraIdFinal, $emp, $listaRayaResolver);

                $metrosLinMonto = 0;
                $reciboExistente = NominaRecibo::query()->where('corrida_id', $corrida->id)->where('empleado_id', $emp->id_Empleado)->first();
                if ($reciboExistente && $reciboExistente->status !== 'pendiente') {
                    throw ValidationException::withMessages(['nomina' => 'No se puede regenerar un recibo que ya no está pendiente.']);
                }
                $faltasDetalle = collect();
                if ($esSemanalObra) {
                    if ($reciboExistente && ! $liquidacion && DB::table('nomina_liquidaciones_obra')->where('recibo_id', $reciboExistente->id)->exists()) {
                        throw ValidationException::withMessages(['nomina' => 'Una liquidación previamente registrada dejó de tener movimientos; revisa el recibo antes de regenerar.']);
                    }
                    $faltasDetalle = DB::table('obra_asistencia_semanal_detalles as d')
                        ->join('obra_asistencia_semanal_reportes as r', 'r.id', '=', 'd.reporte_id')
                        ->where('d.empleado_id', $emp->id_Empleado)->where('d.estado_admin', 'falta_reportada')
                        ->whereBetween('d.fecha', [$inicioVariable->toDateString(), $finVariable->toDateString()])
                        ->where(function ($q) use ($reciboExistente) { $q->whereNull('d.ajuste_nomina_id'); if ($reciboExistente) $q->orWhere('d.ajuste_nomina_id', $reciboExistente->id); })
                        ->select('d.id', 'd.fecha', 'r.obra_id')->lockForUpdate()->get();
                    if ($faltasDetalle->groupBy('fecha')->contains(fn ($dias) => $dias->count() > 1)) {
                        throw ValidationException::withMessages(['nomina' => 'Hay más de una falta para el mismo empleado y fecha; revísala antes de generar nómina.']);
                    }
                    foreach ($faltasDetalle as $falta) {
                        if (DB::table('obras_asistencias')->where('obra_id', $falta->obra_id)->where('empleado_id', $emp->id_Empleado)->whereDate('checked_date', $falta->fecha)->whereNull('deleted_at')->exists()) {
                            throw ValidationException::withMessages(['nomina' => 'Una falta confirmada tiene asistencia registrada; revísala antes de generar nómina.']);
                        }
                    }
                }
                $faltas = round($faltasDetalle->count() * $base / 7, 2);
                $descuentos = 0;

                $bruto = $base + $horasExtra + $metrosLinMonto + $comisionesMonto;
                $dedu  = $faltas + $descuentos;
                $neto  = max(0, $bruto - $dedu);

                $where = [
                    'corrida_id'  => $corrida->id,
                    'empleado_id' => $emp->id_Empleado,
                ];

                $payload = [
                    'obra_id'               => $obraIdFinal,
                    'lista_raya_id'         => $listaRaya?->id,
                    'lista_raya_nombre'     => $listaRaya?->nombre,
                    'lista_raya_tipo'       => $listaRaya?->tipo,
                    'obra_legacy'           => null,
                    'tipo_pago'             => $corrida->tipo_pago,
                    'subtipo'               => $corrida->subtipo,
                    'periodo_label'         => $corrida->periodo_label,
                    'fecha_inicio'          => $corrida->fecha_inicio,
                    'fecha_fin'             => $corrida->fecha_fin,
                    'fecha_pago'            => $corrida->fecha_pago,
                    'sueldo_imss_snapshot'  => $sueldoImss,
                    'complemento_snapshot'  => $complemento,
                    'infonavit_snapshot'    => $infonavitEmpleado,
                    'faltas'               => $faltas,
                    'descuentos'           => 0,
                    'descuentos_legacy'    => 0,
                    'infonavit_legacy'     => $infonavitEmpleado,
                    'horas_extra'          => $horasExtra,
                    'metros_lineales'      => 0,
                    'metros_lin_monto'     => $metrosLinMonto,
                    'comisiones_monto'     => $comisionesMonto,
                    'comisiones_lock'      => 0,
                    'comisiones_cargadas_at' => null,
                    'comisiones_cargadas_by' => null,
                    'factura_monto'        => 0,
                    'notas_legacy'         => null,
                    'total_percepciones'   => $base,
                    'total_deducciones'    => $dedu,
                    'sueldo_neto'          => $neto,
                    'status'               => 'pendiente',
                    'folio'                => null,
                    'referencia_externa'   => null,
                ];

                $recibo = NominaRecibo::updateOrCreate($where, $payload);
                if ($esSemanalObra) {
                    if ($liquidacion) {
                        $duplicada = DB::table('nomina_liquidaciones_obra')->where('empleado_id', $emp->id_Empleado)
                            ->where('semana_inicio', $inicioVariable->toDateString())->where('semana_fin', $finVariable->toDateString())
                            ->where('recibo_id', '!=', $recibo->id)->exists();
                        if ($duplicada) throw ValidationException::withMessages(['nomina' => 'La liquidación de obra de un empleado ya pertenece a otra nómina.']);
                        DB::table('nomina_liquidaciones_obra')->updateOrInsert(['recibo_id' => $recibo->id], [
                            'corrida_id' => $corrida->id, 'empleado_id' => $emp->id_Empleado,
                            'semana_inicio' => $inicioVariable->toDateString(), 'semana_fin' => $finVariable->toDateString(),
                            'comisiones' => $comisionesMonto, 'horas_extra' => $horasExtraComisiones,
                            'detalle' => json_encode($liquidacion['detalle'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                            'updated_at' => now(), 'created_at' => now(),
                        ]);
                    }
                    if ($faltasDetalle->isNotEmpty()) DB::table('obra_asistencia_semanal_detalles')->whereIn('id', $faltasDetalle->pluck('id'))->update(['ajuste_nomina_id' => $recibo->id]);
                } else {
                    $this->syncComisionesTrazadas($recibo, $comisionesDetalle->get($emp->id_Empleado, collect()));
                }

                if ($recibo->wasRecentlyCreated) $creados++;
                else $actualizados++;
            }
        });

        return back()->with('success', "Recibos generados. Nuevos: {$creados}, actualizados: {$actualizados}.");
    }

    public function sincronizarHorasExtraGiralda(NominaCorrida $corrida)
    {
        if (($corrida->status ?? null) !== 'abierta') {
            return back()->with('error', 'Solo puedes sincronizar horas extra Giralda cuando la corrida esta ABIERTA.');
        }

        $recibos = $corrida->recibos()->with('empleado', 'pagosExtra')->get();
        if ($recibos->isEmpty()) {
            return back()->with('error', 'Primero genera recibos para poder sincronizar horas extra Giralda.');
        }

        $empleados = $recibos->pluck('empleado')->filter()->values();
        $horasExtraGiralda = $this->calcularHorasExtraGiraldaPorEmpleado(
            $corrida->fecha_inicio,
            $corrida->fecha_fin,
            $empleados
        );

        $actualizados = 0;
        $totalGiralda = 0.0;

        DB::transaction(function () use ($corrida, $recibos, $horasExtraGiralda, &$actualizados, &$totalGiralda) {
            $this->bloquearCorridaAbierta($corrida);
            $recibosLocked = NominaRecibo::with('pagosExtra', 'comisionesTrazadas')
                ->where('corrida_id', $corrida->id)
                ->whereIn('id', $recibos->pluck('id'))
                ->lockForUpdate()
                ->get();

            foreach ($recibosLocked as $recibo) {
                $heGiralda = $horasExtraGiralda->get((int) $recibo->empleado_id);
                $montoGiralda = (float) ($heGiralda->monto ?? 0);
                $obraLiquidada = config('nomina.liquidacion_semanal_obra', false)
                    ? DB::table('nomina_liquidaciones_obra')->where('recibo_id', $recibo->id)->first()
                    : null;
                $montoComisiones = $obraLiquidada ? (float) $obraLiquidada->horas_extra : (float) $recibo->comisionesTrazadas->sum('horas_extra_monto');
                $recibo->horas_extra = $montoComisiones + $montoGiralda;

                $extraMontoTotal = (float) $recibo->pagosExtra->sum('monto');
                $bruto = (float) ($recibo->total_percepciones ?? 0)
                    + (float) ($recibo->horas_extra ?? 0)
                    + (float) ($recibo->metros_lin_monto ?? 0)
                    + (float) ($recibo->comisiones_monto ?? 0)
                    + $extraMontoTotal;

                $deducciones = $recibo->deduccionesParaNeto();

                $recibo->total_deducciones = $deducciones;
                $recibo->sueldo_neto = max(0, $bruto - $deducciones);
                $recibo->save();

                $totalGiralda += $montoGiralda;
                $actualizados++;
            }
        });

        return back()->with('success', 'Horas extra Giralda sincronizadas. Recibos actualizados: '.$actualizados.'. Total Giralda: $'.number_format($totalGiralda, 2));
    }
    // Guardar todos los recibos de la corrida (submit general)
    public function guardarRecibos(Request $request, NominaCorrida $corrida, ListaRayaResolver $listaRayaResolver)
    {
        if (($corrida->status ?? null) !== 'abierta') {
            return back()->with('error', 'La corrida no esta abierta. No se puede editar.');
        }

        $data = $request->input('recibos', []);
        if (!is_array($data) || empty($data)) {
            return back()->with('error', 'No se recibieron cambios.');
        }

        DB::transaction(function () use ($corrida, $data, $listaRayaResolver) {
            $corridaLocked = $this->bloquearCorridaAbierta($corrida);
            $reciboIds = array_map('intval', array_keys($data));

            $recibos = NominaRecibo::with('empleado')
                ->where('corrida_id', $corridaLocked->id)
                ->whereIn('id', $reciboIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($data as $reciboId => $row) {
                $reciboId = (int)$reciboId;
                $recibo = $recibos->get($reciboId);
                if (!$recibo) continue;

                // 1) Campos editables
                $recibo->infonavit_legacy = (float)($row['infonavit'] ?? $recibo->infonavit_legacy);
                $recibo->faltas           = (float)($row['faltas'] ?? $recibo->faltas);
                $recibo->descuentos       = (float)($row['descuentos'] ?? $recibo->descuentos);
                $recibo->horas_extra      = (float)($row['horas_extra'] ?? $recibo->horas_extra);
                $recibo->metros_lin_monto = (float)($row['metros_lin_monto'] ?? $recibo->metros_lin_monto);
                $recibo->comisiones_monto = (float)($row['comisiones_monto'] ?? $recibo->comisiones_monto);

                $recibo->obra_id = (($row['obra_id'] ?? '') !== '') ? (int)$row['obra_id'] : null;
                $listaRaya = $this->resolveListaRayaParaRecibo(
                    $recibo->obra_id,
                    $recibo->empleado,
                    $listaRayaResolver
                );

                $recibo->lista_raya_id = $listaRaya?->id;
                $recibo->lista_raya_nombre = $listaRaya?->nombre;
                $recibo->lista_raya_tipo = $listaRaya?->tipo;
                $recibo->notas_legacy = $row['notas'] ?? $recibo->notas_legacy;

                // 2) Sincronizar extras multiples
                $extraMontoTotal = $this->syncExtras($recibo, $row['extras'] ?? [], $corridaLocked);

                // 3) Recalcular totales
                $sueldoReal = (float)($recibo->total_percepciones ?? 0);
                $bruto = $sueldoReal
                    + (float)($recibo->horas_extra ?? 0)
                    + (float)($recibo->metros_lin_monto ?? 0)
                    + (float)($recibo->comisiones_monto ?? 0)
                    + $extraMontoTotal;

                $deds = $recibo->deduccionesParaNeto();

                $neto = max(0, $bruto - $deds);

                $recibo->total_deducciones = $deds;
                $recibo->sueldo_neto = $neto;
                $recibo->save();
            }
        });

        return back()->with('success', 'Recibos guardados correctamente.');
    }

    // Autosave: guardar un recibo individual via AJAX
    public function autosave(Request $request, NominaCorrida $corrida, NominaRecibo $recibo, ListaRayaResolver $listaRayaResolver)
    {
        if (($corrida->status ?? null) !== 'abierta') {
            return response()->json(['success' => false, 'message' => 'La corrida no esta abierta.'], 422);
        }

        if ($recibo->corrida_id !== $corrida->id) {
            return response()->json(['success' => false, 'message' => 'El recibo no pertenece a esta corrida.'], 422);
        }

        $request->validate([
            'infonavit'        => 'nullable|numeric',
            'faltas'           => 'nullable|numeric',
            'descuentos'       => 'nullable|numeric',
            'horas_extra'      => 'nullable|numeric',
            'metros_lin_monto' => 'nullable|numeric',
            'comisiones_monto' => 'nullable|numeric',
            'obra_id'          => 'nullable|integer',
            'notas'            => 'nullable|string|max:1000',
            'extras'           => 'nullable|array',
        ]);

        try {
            DB::transaction(function () use ($corrida, $recibo, $request, $listaRayaResolver) {
                $this->bloquearCorridaAbierta($corrida);
                $recibo = NominaRecibo::with('empleado')->whereKey($recibo->id)->lockForUpdate()->firstOrFail();

                // 1) Campos editables
                if ($request->has('infonavit'))        $recibo->infonavit_legacy  = (float)$request->input('infonavit');
                if ($request->has('faltas'))            $recibo->faltas            = (float)$request->input('faltas');
                if ($request->has('descuentos'))        $recibo->descuentos        = (float)$request->input('descuentos');
                if ($request->has('horas_extra'))       $recibo->horas_extra       = (float)$request->input('horas_extra');
                if ($request->has('metros_lin_monto'))  $recibo->metros_lin_monto  = (float)$request->input('metros_lin_monto');
                if ($request->has('comisiones_monto'))  $recibo->comisiones_monto  = (float)$request->input('comisiones_monto');
                if ($request->has('notas'))             $recibo->notas_legacy      = $request->input('notas');

                if ($request->has('obra_id')) {
                    $obraId = $request->input('obra_id');
                    $recibo->obra_id = (($obraId ?? '') !== '') ? (int)$obraId : null;

                    $listaRaya = $this->resolveListaRayaParaRecibo(
                        $recibo->obra_id,
                        $recibo->empleado,
                        $listaRayaResolver
                    );

                    $recibo->lista_raya_id     = $listaRaya?->id;
                    $recibo->lista_raya_nombre = $listaRaya?->nombre;
                    $recibo->lista_raya_tipo   = $listaRaya?->tipo;
                }

                // 2) Sincronizar extras multiples
                $extraMontoTotal = $this->syncExtras($recibo, $request->input('extras') ?? [], $corrida);

                // 3) Recalcular totales
                $sueldoReal = (float)($recibo->total_percepciones ?? 0);
                $bruto = $sueldoReal
                    + (float)($recibo->horas_extra ?? 0)
                    + (float)($recibo->metros_lin_monto ?? 0)
                    + (float)($recibo->comisiones_monto ?? 0)
                    + $extraMontoTotal;

                $deds = $recibo->deduccionesParaNeto();

                $neto = max(0.0, $bruto - $deds);

                $recibo->total_deducciones = $deds;
                $recibo->sueldo_neto       = $neto;
                $recibo->save();
            });

            // Recalcular KPIs globales
            $corrida->load('recibos.pagosExtra');
            $totales = $this->totalesRecibos($corrida);

            $recibo->refresh();
            $currentExtras = DB::table('nomina_pagos_extra')->where('recibo_id', $recibo->id)->get();

            return response()->json([
                'success' => true,
                'recibo'  => [
                    'id'                 => $recibo->id,
                    'total_percepciones' => $recibo->total_percepciones,
                    'total_deducciones'  => $recibo->total_deducciones,
                    'sueldo_neto'        => $recibo->sueldo_neto,
                    'lista_raya_id'      => $recibo->lista_raya_id,
                    'lista_raya_nombre'  => $recibo->lista_raya_nombre ?: 'Sin clasificar',
                    'lista_raya_tipo'    => $recibo->lista_raya_tipo,
                    'extras' => $currentExtras->map(fn ($ex) => [
                        'id'    => $ex->id,
                        'tipo'  => $ex->tipo,
                        'monto' => $ex->monto,
                        'notas' => $ex->notas,
                    ]),
                ],
                'kpis' => $totales + [
                    'total_infonavit'   => $corrida->recibos->sum('infonavit_legacy'),
                    'total_horas_extra' => (float) $corrida->recibos->sum('horas_extra'),
                ]
            ]);

        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Calcula las horas extra de Giralda en pesos por empleado para un periodo.
     * Devuelve una coleccion keyed por empleado_id con total_horas, tarifa_hora_extra y monto.
     */
    private function calcularHorasExtraGiraldaPorEmpleado($fechaInicio, $fechaFin, $empleados)
    {
        $empleados = collect($empleados)->keyBy('id_Empleado');

        if ($empleados->isEmpty()) {
            return collect();
        }

        return GiraldaHoraExtra::query()
            ->whereIn('empleado_id', $empleados->keys())
            ->whereDate('fecha', '>=', Carbon::parse($fechaInicio)->toDateString())
            ->whereDate('fecha', '<=', Carbon::parse($fechaFin)->toDateString())
            ->get()
            ->groupBy('empleado_id')
            ->map(function ($registros, $empleadoId) {
                $resumen = app(\App\Services\Empleados\GiraldaHoraExtraSnapshotService::class)->resumen($registros);
                if ($resumen['pendientes'] > 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'horas_extra' => 'El empleado '.$empleadoId.' tiene horas extra sin snapshot. Completa los registros históricos antes de sincronizar nómina.',
                    ]);
                }

                return (object) array_merge($resumen, ['empleado_id' => (int) $empleadoId]);
            });
    }
    private function syncComisionesTrazadas(NominaRecibo $recibo, $comisionesEmpleado): void
    {
        $idsProcesados = [];

        foreach ($comisionesEmpleado as $comision) {
            $comisionPersonalId = (int) ($comision->comision_personal_id ?? 0);
            if ($comisionPersonalId <= 0) {
                continue;
            }

            NominaReciboComision::updateOrCreate(
                [
                    'recibo_id' => $recibo->id,
                    'comision_personal_id' => $comisionPersonalId,
                ],
                [
                    'corrida_id' => $recibo->corrida_id,
                    'comision_id' => (int) ($comision->comision_id ?? 0),
                    'empleado_id' => (int) ($comision->empleado_id ?? $recibo->empleado_id),
                    'obra_id' => $comision->obra_id ?? $recibo->obra_id,
                    'fecha_comision' => $comision->fecha_comision ?? null,
                    'importe_comision' => (float) ($comision->importe_comision ?? 0),
                    'produccion_monto' => (float) ($comision->produccion_monto ?? 0),
                    'tiempo_extra' => (float) ($comision->tiempo_extra ?? 0),
                    'horas_extra_cantidad' => (float) ($comision->horas_extra_cantidad ?? $comision->tiempo_extra ?? 0),
                    'tarifa_hora_extra_snapshot' => (float) ($comision->tarifa_hora_extra_snapshot ?? 0),
                    'horas_extra_monto' => (float) ($comision->horas_extra_monto ?? 0),
                    'rol' => $comision->rol ?? null,
                ]
            );

            $idsProcesados[] = $comisionPersonalId;
        }

        $query = NominaReciboComision::where('recibo_id', $recibo->id);
        if (!empty($idsProcesados)) {
            $query->whereNotIn('comision_personal_id', $idsProcesados);
        }
        $query->delete();
    }
    private function syncExtras(NominaRecibo $recibo, array $extrasEnviados, $corrida): float
    {
        $extraMontoTotal = 0.0;
        $idsProcesados   = [];

        if (!is_array($extrasEnviados)) {
            $extrasEnviados = [];
        }

        foreach ($extrasEnviados as $exRow) {
            $tipo  = trim((string)($exRow['tipo'] ?? ''));
            $monto = (float)($exRow['monto'] ?? 0);
            $notas = (string)($exRow['notas'] ?? '');
            $exId  = isset($exRow['id']) && $exRow['id'] !== '' ? (int)$exRow['id'] : null;

            if ($tipo === '' || $monto <= 0) {
                continue;
            }

            $payloadExtra = [
                'empleado_id'        => (int)($exRow['empleado_id'] ?? $recibo->empleado_id),
                'obra_id'            => (($exRow['obra_id'] ?? '') !== '') ? (int)$exRow['obra_id'] : $recibo->obra_id,
                'tipo'               => $tipo,
                'anio'               => (int)($exRow['anio'] ?? now()->year),
                'concepto'           => $tipo,
                'monto'              => $monto,
                'fecha_pago'         => $exRow['fecha_pago'] ?? $corrida->fecha_pago,
                'folio'              => $exRow['folio'] ?? null,
                'referencia_externa' => $exRow['referencia_externa'] ?? null,
                'notas'              => $notas,
                'updated_at'         => now(),
            ];

            if ($exId) {
                DB::table('nomina_pagos_extra')
                    ->where('id', $exId)
                    ->where('recibo_id', $recibo->id)
                    ->update($payloadExtra);
                $idsProcesados[] = $exId;
            } else {
                $payloadExtra['recibo_id']  = $recibo->id;
                $payloadExtra['created_at'] = now();
                $newId = DB::table('nomina_pagos_extra')->insertGetId($payloadExtra);
                $idsProcesados[] = $newId;
            }

            $extraMontoTotal += $monto;
        }

        // Eliminar extras que no vinieron en la peticion
        DB::table('nomina_pagos_extra')
            ->where('recibo_id', $recibo->id)
            ->whereNotIn('id', $idsProcesados)
            ->delete();

        return $extraMontoTotal;
    }

    public function destroyRecibos(NominaCorrida $corrida)
    {
        abort_unless(auth()->user()?->can('nomina.corridas.delete.access'), 403);

        if (($corrida->status ?? null) !== 'abierta') {
            return back()->with('error', 'Solo puedes borrar recibos si la corrida esta ABIERTA.');
        }

        $deleted = DB::transaction(fn () => $this->bloquearCorridaAbierta($corrida)->recibos()->delete());
        return back()->with('success', "Recibos eliminados: {$deleted}.");
    }

    public function destroy(NominaCorrida $corrida)
    {
        abort_unless(auth()->user()?->can('nomina.corridas.delete.access'), 403);

        if (($corrida->status ?? null) !== 'abierta') {
            return back()->with('error', 'Solo puedes eliminar una corrida si esta ABIERTA.');
        }

        DB::transaction(function () use ($corrida) {
            $corrida = $this->bloquearCorridaAbierta($corrida);
            $corrida->recibos()->delete();
            $corrida->delete();
        });

        return redirect()
            ->route('nomina.generador.index')
            ->with('success', 'Corrida eliminada correctamente.');
    }

    private function bloquearCorridaAbierta(NominaCorrida $corrida): NominaCorrida
    {
        $corrida = NominaCorrida::whereKey($corrida->id)->lockForUpdate()->firstOrFail();
        if ($corrida->status !== 'abierta') {
            throw ValidationException::withMessages(['corrida' => 'La corrida ya no está abierta.']);
        }

        return $corrida;
    }

    public function cerrar(NominaCorrida $corrida, CostoSueldoObraService $costos)
    {
        abort_unless(auth()->user()?->can('nomina.corridas.close.access'), 403);

        $resultado = DB::transaction(function () use ($corrida, $costos) {
            $corrida = NominaCorrida::whereKey($corrida->id)->lockForUpdate()->first();

            if (($corrida->status ?? null) !== 'abierta') {
                return ['error', 'Solo puedes cerrar una corrida ABIERTA.'];
            }

            if (!$corrida->recibos()->exists()) {
                return ['error', 'No hay recibos para cerrar.'];
            }

            $corrida->recibos()->withSum('pagosExtra as importe_extras', 'monto')
                ->chunkById(200, function ($recibos) {
                    foreach ($recibos as $recibo) {
                        $recibo->total_deducciones = $recibo->deduccionesParaNeto();
                        $recibo->sueldo_neto = max(0, $recibo->brutoConExtras((float) $recibo->importe_extras) - $recibo->total_deducciones);
                        $recibo->save();
                    }
                });

            $costos->registrarCierre($corrida);
            $corrida->update([
                'status' => 'cerrada',
                'closed_by' => auth()->id(),
                'closed_at' => now(),
            ]);

            return ['success', 'Corrida cerrada.'];
        });

        if ($resultado[0] === 'error') {
            return back()->with('error', $resultado[1]);
        }

        return back()->with('success', $resultado[1]);
    }

    public function marcarPagada(NominaCorrida $corrida)
    {
        abort_unless(auth()->user()?->can('nomina.corridas.pay.access'), 403);

        $resultado = DB::transaction(function () use ($corrida) {
            $corrida = NominaCorrida::whereKey($corrida->id)->lockForUpdate()->first();

            if (($corrida->status ?? null) !== 'cerrada') {
                return ['error', 'Solo puedes marcar pagada una corrida CERRADA.'];
            }

            $corrida->update([
                'status' => 'pagada',
                'paid_by' => auth()->id(),
                'paid_at' => now(),
            ]);

            $corrida->recibos()->update(['status' => 'pagado']);

            return ['success', 'Corrida marcada como PAGADA.'];
        });

        if ($resultado[0] === 'error') {
            return back()->with('error', $resultado[1]);
        }

        return back()->with('success', $resultado[1]);
    }

    public function reabrir(NominaCorrida $corrida)
    {
        abort_unless(auth()->user()?->can('nomina.corridas.reopen.access'), 403);

        $resultado = DB::transaction(function () use ($corrida) {
            $corrida = NominaCorrida::whereKey($corrida->id)->lockForUpdate()->first();

            if (($corrida->status ?? null) !== 'cerrada') {
                return ['error', 'Solo puedes reabrir una corrida CERRADA.'];
            }

            $corrida->recibos()->update([
                'costo_obra_id' => null,
                'costo_obra_concepto_id' => null,
                'costo_obra_sueldo' => null,
                'costo_obra_revision' => null,
            ]);

            $corrida->update([
                'status' => 'abierta',
                'closed_by' => null,
                'closed_at' => null,
            ]);

            return ['success', 'Corrida reabierta.'];
        });

        if ($resultado[0] === 'error') {
            return back()->with('error', $resultado[1]);
        }

        return back()->with('success', $resultado[1]);
    }
}
