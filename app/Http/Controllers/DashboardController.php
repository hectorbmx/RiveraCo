<?php

namespace App\Http\Controllers;

use App\Models\Obra;
use App\Services\Obras\ResumenInicioObras;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ResumenInicioObras $resumen): View
    {
        $obras = Obra::query()
            ->visiblePara($request->user())
            ->where('estatus_nuevo', Obra::ESTATUS_EJECUCION)
            ->with([
                'asignacionesMaquina' => fn ($asignaciones) => $asignaciones->abiertas()->with('maquina')->latest('fecha_inicio'),
                'empleadosAsignados' => fn ($asignaciones) => $asignaciones->where('activo', true)->with(['empleado', 'rol']),
            ])
            ->orderByDesc('fecha_inicio_real')
            ->orderByDesc('id')
            ->paginate(12);

        $obras->setCollection($resumen->tarjetas($obras->getCollection()));

        return view('dashboard.index', compact('obras'));
    }
}
