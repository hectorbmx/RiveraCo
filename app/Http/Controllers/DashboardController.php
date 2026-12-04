<?php

namespace App\Http\Controllers;

use App\Models\Obra;
use App\Services\Obras\ResumenInicioObras;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ResumenInicioObras $resumen): View
    {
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
}
