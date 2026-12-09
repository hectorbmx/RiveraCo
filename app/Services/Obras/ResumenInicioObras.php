<?php

namespace App\Services\Obras;

use App\Models\CivilCatalogImport;
use App\Models\CivilEstimation;
use App\Models\Obra;
use App\Models\ObraEmpleado;
use App\Models\ObraFactura;
use App\Models\ObraFacturaPago;
use App\Models\ObraPila;
use App\Models\SatCfdi;
use App\Models\SatFactura;
use Illuminate\Support\Collection;

class ResumenInicioObras
{
    public function __construct(private CostosObraService $costos)
    {
    }

    public function tarjetas(Collection $obras): Collection
    {
        if ($obras->isEmpty()) {
            return $obras;
        }

        $ids = $obras->pluck('id');
        [$civiles, $perforaciones] = $obras->partition(fn (Obra $obra) => $this->esCivil($obra));
        $pilas = ObraPila::query()->activas()->whereIn('obra_id', $perforaciones->pluck('id'))
            ->withSum('detallesComision as cantidad_ejecutada', 'cantidad')->get()->groupBy('obra_id');

        $catalogos = CivilCatalogImport::query()->whereIn('obra_id', $civiles->pluck('id'))
            ->whereIn('status', ['imported', 'validated'])->get(['id', 'obra_id', 'total_amount']);
        $estimado = CivilEstimation::query()->whereIn('civil_catalog_import_id', $catalogos->pluck('id'))
            ->where('status', 'confirmed')
            ->selectRaw('obra_id, SUM(subtotal) as total')->groupBy('obra_id')->pluck('total', 'obra_id');
        $presupuestoCivil = $catalogos->groupBy('obra_id')->map(fn (Collection $grupo) => $grupo->sum('total_amount'));

        $cobros = ObraFacturaPago::query()->whereIn('obra_id', $ids)
            ->selectRaw('obra_id, SUM(monto) as total')->groupBy('obra_id')->pluck('total', 'obra_id');
        $facturasRegistradas = ObraFactura::query()->whereIn('obra_id', $ids)->where('estado', '!=', 'cancelada')
            ->selectRaw("obra_id, SUM(monto) as facturado, SUM(CASE WHEN estado = 'pagada' THEN monto ELSE 0 END) as cobrado")
            ->groupBy('obra_id')->get()->keyBy('obra_id');
        $facturasSat = $this->facturacionSatPorObra($ids);
        $gastos = $this->costos->porObra($ids);

        return $obras->map(function (Obra $obra) use ($pilas, $estimado, $presupuestoCivil, $cobros, $facturasRegistradas, $facturasSat, $gastos) {
            $perforaciones = $pilas->get($obra->id, collect());
            $esCivil = $this->esCivil($obra);
            $avance = $esCivil
                ? $this->porcentaje($estimado[$obra->id] ?? 0, $presupuestoCivil[$obra->id] ?? 0)
                : $this->porcentaje($perforaciones->sum('cantidad_ejecutada'), $perforaciones->sum('cantidad_programada'));

            $personal = $this->personalAsignado($obra);

            $facturasObra = $facturasRegistradas->get($obra->id);
            $montoObra = $obra->monto_modificado ?? $obra->monto_contratado;

            return [
                'obra' => $obra,
                'monto_obra' => $montoObra,
                'maquinas' => $obra->asignacionesMaquina->pluck('maquina.nombre')->filter()->unique(),
                'residentes' => $personal->where('residente', true)->pluck('nombre')->filter()->unique(),
                'personal' => $personal,
                'avance' => $avance,
                'base_avance' => $esCivil ? 'Estimaciones confirmadas' : 'Perforaciones ejecutadas',
                'facturado' => $this->porcentaje($facturasSat[$obra->id] ?? $facturasObra?->facturado ?? 0, $montoObra ?? 0),
                'cobrado' => $this->porcentaje($cobros[$obra->id] ?? $facturasObra?->cobrado ?? 0, $montoObra ?? 0),
                'costos' => $gastos[$obra->id],
            ];
        });
    }

    public function personalAsignado(Obra $obra): Collection
    {
        return $obra->empleadosAsignados->filter(fn (ObraEmpleado $asignacion) => $asignacion->empleado)
            ->map(function (ObraEmpleado $asignacion) {
                $puesto = $asignacion->puesto_en_obra ?: ($asignacion->rol?->nombre ?: $asignacion->empleado->Puesto);

                return [
                    'nombre' => $asignacion->empleado->nombre_completo,
                    'puesto' => $puesto ?: 'Sin puesto registrado',
                    'residente' => str_contains(mb_strtoupper((string) $puesto), 'RESIDENTE')
                        || mb_strtoupper(trim((string) $asignacion->rol?->nombre)) === 'RESIDENTE',
                ];
            })->sortBy('nombre');
    }

    private function facturacionSatPorObra(Collection $ids): Collection
    {
        $emitidas = SatFactura::query()->whereIn('obra_id', $ids)
            ->where('tipo_comprobante', 'I')->whereNotNull('uuid')->whereNull('orden_compra_id')
            ->latest('fecha_emision')->latest('id')->get(['obra_id', 'uuid', 'total', 'estado']);
        $descargadas = SatCfdi::query()->whereIn('obra_id', $ids)
            ->where('tipo_comprobante', 'I')->whereNotNull('uuid')->whereNull('orden_compra_id')
            ->whereHas('downloadRequest', fn ($descarga) => $descarga->where('tipo_descarga', 'issued'))
            ->get(['obra_id', 'uuid', 'total']);

        return $emitidas->toBase()->concat($descargadas)
            ->filter(fn ($factura) => trim((string) $factura->uuid) !== '')
            ->groupBy('obra_id')
            ->map(fn (Collection $facturas) => $facturas
                ->unique(fn ($factura) => strtoupper(trim($factura->uuid)))
                ->reject(fn ($factura) => in_array($factura->estado, ['cancelada', 'borrador', 'error'], true))
                ->sum('total'));
    }

    private function esCivil(Obra $obra): bool
    {
        return in_array(strtoupper(trim((string) $obra->tipo_obra)), ['OBRA_CIVIL', 'CIVIL'], true);
    }

    private function porcentaje(float $cantidad, float $base): ?int
    {
        return $base > 0 ? (int) round(max(0, $cantidad) / $base * 100) : null;
    }
}
