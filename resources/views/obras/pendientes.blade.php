@extends('layouts.admin')
@section('title', 'Pendientes de obras')
@section('content')
<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-bold text-slate-900">Pendientes de obras</h1>
            <p class="text-sm text-slate-600">Obras disponibles para tu usuario. Las órdenes incluyen borradores por revisar.</p></div>
        <a href="{{ route('obras.index') }}" class="text-sm text-blue-700">Volver a obras</a>
    </div>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-700"><tr><th class="p-3">Obra</th><th class="p-3">Requisiciones</th><th class="p-3">Órdenes</th><th class="p-3">Borradores de factura</th></tr></thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($obras as $obra)
                    @php $p = $counts[$obra->id]; @endphp
                    <tr>
                        <td class="p-3"><span class="block font-semibold">{{ $obra->nombre }}</span><span class="text-xs text-slate-500">{{ $obra->clave_obra }}</span></td>
                        <td class="p-3">@if($p['requisiciones']) <a class="text-blue-700 underline" href="{{ route('obras.edit', ['obra' => $obra->id, 'tab' => 'requisiciones']) }}">{{ $p['requisiciones'] }} por autorizar</a> @else — @endif</td>
                        <td class="p-3">@if($p['ordenes']) <a class="text-blue-700 underline" href="{{ route('obras.edit', ['obra' => $obra->id, 'tab' => 'ordenes-compra']) }}">{{ $p['ordenes'] }} por revisar</a> @else — @endif</td>
                        <td class="p-3">@if($p['borradores']) <a class="text-blue-700 underline" href="{{ route('obras.edit', ['obra' => $obra->id, 'tab' => 'facturacion']) }}">{{ $p['borradores'] }} por autorizar</a> @else — @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">No hay pendientes en tus obras.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $obras->links() }}
</div>
@endsection
