@extends('layouts.admin')
@section('title', 'Ficha de herramienta')
@section('content')
@php
    $tabs = ['ficha' => 'Ficha', 'movimientos' => 'Movimientos', 'mantenimientos' => 'Mantenimientos', 'dientes' => 'Dientes'];
    $tab = request()->string('tab')->toString();
    $tab = isset($tabs[$tab]) ? $tab : 'ficha';
    $actual = $bote->asignacionActiva;
@endphp
<div class="mx-auto max-w-7xl space-y-4">
    <a href="{{ route('giralda.herramienta.index') }}" class="text-sm font-semibold text-blue-800">← Herramienta de Giralda</a>
    <header class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-slate-200 border-l-4 border-l-[#0B265A] bg-white p-4 shadow-sm sm:p-5">
        <div>
            <p class="text-xs font-semibold text-slate-600">Código {{ $bote->herramienta->codigo }}</p>
            <h1 class="text-2xl font-bold text-[#0B265A]">{{ $bote->herramienta->nombre }}</h1>
            @if ($actual)
                <p class="text-sm text-slate-700">{{ $actual->asignacionMaquina->obra?->nombre }} · {{ $actual->asignacionMaquina->maquina?->codigo }} @if($actual->responsable) · {{ $actual->responsable }} @endif</p>
            @endif
            @if ($tab === 'ficha' && $bote->ubicacion_inicial)
                <p class="mt-1 text-sm text-slate-600">Ubicación en la carga inicial · {{ $bote->ubicacion_inicial }}</p>
            @endif
        </div>
        <span class="rounded-full bg-sky-50 px-3 py-1 text-sm font-semibold text-[#0B265A]">{{ $bote->situacion }}</span>
    </header>
    @include('giralda.herramienta.mensajes')
    <nav aria-label="Ficha de herramienta" class="flex flex-wrap gap-2 text-sm">
        @foreach ($tabs as $clave => $label)
            <a @if($tab === $clave) aria-current="page" @endif href="{{ route('giralda.herramienta.show', ['bote' => $bote, 'tab' => $clave]) }}"
               class="rounded-md px-3 py-2 font-semibold {{ $tab === $clave ? 'bg-[#0B265A] text-white' : 'bg-white text-slate-700' }}">{{ $label }}</a>
        @endforeach
    </nav>

    @if ($tab === 'ficha')
        @if ($bote->notas_iniciales)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                <h2 class="font-semibold">Observaciones de la carga inicial</h2>
                <p>{{ $bote->notas_iniciales }}</p>
            </div>
        @endif
        <form method="POST" action="{{ route('giralda.herramienta.update', $bote) }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
            @csrf
            @method('PUT')
            @include('giralda.herramienta.ficha')
            <div class="flex justify-end border-t border-slate-200 pt-4">
                <button class="rounded-xl bg-[#0B265A] px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Guardar ficha</button>
            </div>
        </form>
    @elseif ($tab === 'movimientos')
        @include('giralda.herramienta.movimientos')
    @elseif ($tab === 'mantenimientos')
        @include('giralda.herramienta.mantenimientos')
    @else
        @include('giralda.herramienta.dientes')
    @endif
</div>
@endsection
