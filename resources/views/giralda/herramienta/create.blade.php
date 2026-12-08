@extends('layouts.admin')
@section('title', 'Registrar herramienta')
@section('content')
<div class="mx-auto max-w-7xl space-y-4">
    <a href="{{ route('giralda.herramienta.index') }}" class="text-sm font-semibold text-blue-800">← Herramienta de Giralda</a>
    <h1 class="text-2xl font-bold text-[#0B265A]">Registrar herramienta</h1>
    @include('giralda.herramienta.mensajes')
    <form method="POST" action="{{ route('giralda.herramienta.store') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
        @csrf
        @include('giralda.herramienta.ficha')
        <div class="flex justify-end border-t border-slate-200 pt-4">
            <button class="rounded-xl bg-[#0B265A] px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Guardar herramienta</button>
        </div>
    </form>
</div>
@endsection
