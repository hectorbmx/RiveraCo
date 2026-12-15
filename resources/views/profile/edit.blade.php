@extends('layouts.admin')
@section('title', 'Mi perfil')
@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Mi perfil</h1>
        <p class="mt-1 text-sm text-slate-600">Consulta tus datos y administra tu contraseña.</p>
    </div>
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">Información institucional</h2>
        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
            <div><dt class="text-sm text-slate-500">Nombre</dt><dd class="font-medium">{{ $user->name }}</dd></div>
            <div><dt class="text-sm text-slate-500">Correo</dt><dd class="font-medium">{{ $user->email }}</dd></div>
            <div><dt class="text-sm text-slate-500">Puesto</dt><dd class="font-medium">{{ $user->empleado?->Puesto ?: 'Sin registrar' }}</dd></div>
            <div><dt class="text-sm text-slate-500">Área</dt><dd class="font-medium">{{ $user->empleado?->Area ?: 'Sin registrar' }}</dd></div>
            <div><dt class="text-sm text-slate-500">Roles</dt><dd class="font-medium">{{ $user->getRoleNames()->join(', ') ?: 'Sin asignar' }}</dd></div>
        </dl>
    </section>
    <section id="contrasena" class="scroll-mt-20 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">Cambiar contraseña</h2>
        <form method="POST" action="{{ route('password.update') }}" class="mt-4 max-w-md space-y-4">
            @csrf @method('PUT')
            @foreach (['current_password' => 'Contraseña actual', 'password' => 'Nueva contraseña', 'password_confirmation' => 'Confirmar contraseña'] as $field => $label)
                <div><label for="{{ $field }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="password" required autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}" class="mt-1 block w-full rounded-lg border-slate-300">
                    <x-input-error :messages="$errors->updatePassword->get($field)" class="mt-1" />
                </div>
            @endforeach
            <button class="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800">Guardar contraseña</button>
            @if(session('status') === 'password-updated') <p role="status" class="text-sm text-green-700">Contraseña actualizada.</p> @endif
        </form>
    </section>
    <section id="actividad" class="scroll-mt-20 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">Mi actividad reciente</h2>
        <p class="mt-1 text-sm text-slate-600">Últimos movimientos disponibles de requisiciones, compras y borradores de factura.</p>
        <ul class="mt-4 divide-y divide-slate-200">
            @forelse($events as $event)
                <li class="flex flex-wrap justify-between gap-2 py-3 text-sm">
                    <span>{{ $event['label'] }} · {{ $event['reference'] }}</span>
                    <time class="text-slate-500" datetime="{{ $event['date']->toIso8601String() }}">{{ $event['date']->format('d/m/Y H:i') }}</time>
                </li>
            @empty
                <li class="py-4 text-sm text-slate-500">Aún no hay movimientos disponibles.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
