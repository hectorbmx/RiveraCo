@php
    $historialAutorizaciones = \Illuminate\Support\Facades\DB::table('obra_requisicion_autorizaciones as a')
        ->join('users as u', 'u.id', '=', 'a.usuario_id')
        ->join('obra_requisicion_autorizacion_detalles as d', 'd.autorizacion_id', '=', 'a.id')
        ->join('obra_requisicion_detalles as p', 'p.id', '=', 'd.requisicion_detalle_id')
        ->where('a.obra_requisicion_id', $requisicion->id)
        ->orderByDesc('a.id')->orderBy('p.id')
        ->get(['a.created_at', 'u.name as usuario', 'p.descripcion', 'd.cantidad_anterior', 'd.cantidad_nueva']);
@endphp
@if($historialAutorizaciones->isNotEmpty())
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="font-semibold text-[#0B265A]">Historial de autorizaciones</h2>
        <ul class="mt-2 divide-y divide-slate-200 text-sm">
            @foreach($historialAutorizaciones as $registro)
                <li class="py-2">
                    <div class="font-semibold text-slate-800">{{ $registro->descripcion }}</div>
                    <div class="text-slate-600">
                        {{ \Carbon\Carbon::parse($registro->created_at)->format('d/m/Y H:i') }} · {{ $registro->usuario }}
                    </div>
                    <div class="text-slate-600">
                        Autorizado de {{ number_format($registro->cantidad_anterior, 3) }}
                        a {{ number_format($registro->cantidad_nueva, 3) }}
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
