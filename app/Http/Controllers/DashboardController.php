<?php

namespace App\Http\Controllers;

use App\Models\Maquina;
use App\Models\Obra;
use App\Services\Obras\ResumenInicioObras;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ResumenInicioObras $resumen): View
    {
        if ($request->query('vista') === 'maquinas') {
            return $this->maquinas($request, $resumen);
        }

        $tipos = [
            'pilas' => ['PILAS'],
            'pozos' => ['POZOS'],
            'civil' => ['OBRA_CIVIL', 'CIVIL'],
        ];
        $tipo = $request->query('tipo_obra');
        $tipo = is_string($tipo) && isset($tipos[$tipo]) ? $tipo : 'todas';

        $obras = Obra::query()
            ->visiblePara($request->user())
            ->where('estatus_nuevo', Obra::ESTATUS_EJECUCION)
            ->when(isset($tipos[$tipo]), fn ($query) => $query
                ->whereIn(DB::raw('UPPER(TRIM(tipo_obra))'), $tipos[$tipo]))
            ->with([
                'asignacionesMaquina' => fn ($asignaciones) => $asignaciones->abiertas()->with('maquina')->latest('fecha_inicio'),
                'empleadosAsignados' => fn ($asignaciones) => $asignaciones->where('activo', true)->with(['empleado', 'rol']),
            ])
            ->orderByDesc('fecha_inicio_real')
            ->orderByDesc('id')
            ->paginate(12);

        if ($tipo !== 'todas') {
            $obras->appends(['tipo_obra' => $tipo]);
        }
        $obras->setCollection($resumen->tarjetas($obras->getCollection()));

        return view('dashboard.index', compact('obras', 'tipo'));
    }

    private function maquinas(Request $request, ResumenInicioObras $resumen): View
    {
        $estados = [
            Maquina::ESTADO_OPERATIVA => 'Operativa',
            Maquina::ESTADO_EN_REPARACION => 'En reparación',
            Maquina::ESTADO_FUERA_SERVICIO => 'Fuera de servicio',
            Maquina::ESTADO_BAJA_DEFINITIVA => 'Baja definitiva',
        ];
        $ubicaciones = [
            Maquina::UBIC_EN_OBRA => 'En obra',
            Maquina::UBIC_EN_CAMINO => 'En camino',
            Maquina::UBIC_EN_REPARACION => 'En reparación',
            Maquina::UBIC_EN_PATIO => 'En patio',
        ];
        $estado = $request->query('estado');
        $estado = is_string($estado) && isset($estados[$estado]) ? $estado : '';
        $ubicacion = $request->query('ubicacion');
        $ubicacion = is_string($ubicacion) && isset($ubicaciones[$ubicacion]) ? $ubicacion : '';

        $maquinas = Maquina::query()
            ->withCount('asignacionesAbiertas')
            ->with(['asignacionActiva.obra' => fn ($obras) => $obras
                ->visiblePara($request->user())
                ->with(['empleadosAsignados' => fn ($asignaciones) => $asignaciones->where('activo', true)->with(['empleado', 'rol'])])
                ->select('id', 'clave_obra', 'nombre', 'fecha_fin_programada')])
            ->when($estado === Maquina::ESTADO_FUERA_SERVICIO, fn ($query) => $query
                ->whereIn('estado', [Maquina::ESTADO_FUERA_SERVICIO, 'fuera_de_servicio']))
            ->when($estado !== '' && $estado !== Maquina::ESTADO_FUERA_SERVICIO, fn ($query) => $query->where('estado', $estado))
            ->when($ubicacion !== '', fn ($query) => $query->where('ubicacion', $ubicacion))
            ->orderBy('codigo')
            ->get();

        $personalPorObra = $maquinas->pluck('asignacionActiva.obra')->filter()->keyBy('id')
            ->map(fn (Obra $obra) => $resumen->personalAsignado($obra));

        return view('dashboard.maquinas', compact('maquinas', 'estados', 'ubicaciones', 'estado', 'ubicacion', 'personalPorObra'));
    }
}
