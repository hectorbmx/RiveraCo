<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.theme')
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Rivera Construcciones — Panel</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>

<body class="rivera-page bg-slate-100 text-slate-900 antialiased h-screen overflow-hidden">
    @php
        $menuPermissions = auth()->user()
            ? auth()->user()->getAllPermissions()->pluck('name')->flip()
            : collect();

        $canMenu = fn (string $permission): bool => $menuPermissions->has($permission);
    @endphp

    <div class="rivera-shell flex h-screen overflow-hidden">
        <div id="sidebar-backdrop" hidden class="fixed inset-0 z-50 bg-black/50"></div>

        {{-- SIDEBAR --}}
        <aside id="sidebar" class="w-64 h-screen flex-shrink-0 bg-[#0B265A] text-white flex flex-col transition-all duration-300">
            <button type="button" id="sidebar-close" aria-label="Cerrar menú"
                    class="absolute right-1 top-1 hidden h-10 w-10 text-2xl">&times;</button>

            {{-- Logo --}}
            
            <a href="{{ route('dashboard') }}"
               aria-label="Rivera Construcciones, ir al Dashboard"
               @if(request()->routeIs('dashboard')) aria-current="page" @endif
               class="flex items-center px-6 py-6 gap-3 border-b border-white/10 hover:bg-white/10 focus-visible:outline focus-visible:-outline-offset-2 focus-visible:outline-white">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center overflow-hidden">
                    <img 
                        src="{{ asset('images/logo.png') }}" 
                        alt="Rivera Construcciones"
                        class="w-full h-full object-contain"
                    >
                </div>

                <div class="font-semibold text-lg leading-tight sidebar-text">
                    Rivera<br>Construcciones
                </div>
            </a>


            {{-- MENU: production icons are intentional; preserve UTF-8 and do not normalize them. --}}
            <nav class="flex-1 overflow-y-auto py-6 space-y-1">
                 <!-- @if($canMenu('dashboard.access'))
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->routeIs('dashboard') ? 'bg-white/10' : '' }}"
                   title="Dashboard">
                    <span class="text-lg">📊</span>
                    <span class="sidebar-text">Dashboard</span>
                </a>
                @endif -->
                @if($canMenu('factuas.access'))
                <a href="{{ route('facturas.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->is('facturas*') ? 'bg-white/10' : '' }}"
                   title="Facturas">
                    <span class="text-lg">👥</span>
                    <span class="sidebar-text">Facturas</span>
                </a>
                @endif
                @if($canMenu('clientes.access'))
                <a href="{{ route('clientes.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->is('clientes*') ? 'bg-white/10' : '' }}"
                   title="Clientes">
                    <span class="text-lg">👥</span>
                    <span class="sidebar-text">Clientes</span>
                </a>
                @endif
                @if($canMenu('agenda.access'))
                <a href="{{ route('agenda.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->routeIs('agenda.*') ? 'bg-white/10' : '' }}"
                   title="Agenda">
                    <span class="text-lg">TEL</span>
                    <span class="sidebar-text">Agenda</span>
                </a>
                @endif
                @if($canMenu('agenda.access'))
                <a href="{{ route('calendario-operacional.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->routeIs('calendario-operacional.*') ? 'bg-white/10' : '' }}"
                   title="Calendario operacional">
                    <span class="text-lg">🗓️</span>
                    <span class="sidebar-text">Calendario</span>
                </a>
                @endif
                <a href="{{ route('seguimientos.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->routeIs('seguimientos.*') ? 'bg-white/10' : '' }}"
                   title="Seguimientos" @if(request()->routeIs('seguimientos.*')) aria-current="page" @endif>
                    <span class="text-lg" aria-hidden="true">✉️</span>
                    <span class="sidebar-text">Seguimientos</span>
                </a>
                @if($canMenu('obras.access'))
                <a href="{{ route('presupuesto.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->routeIs('presupuesto.*') ? 'bg-white/10' : '' }}"
                   title="Presupuestos">
                    <span class="text-lg">📋</span>
                    <span class="sidebar-text">Presupuestos</span>
                </a>

                <a href="{{ route('obras.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->is('obras*') ? 'bg-white/10' : '' }}"
                   title="Obras">
                    <span class="text-lg">🏗️</span>
                    <span class="sidebar-text">Obras</span>
                </a>

                <a href="{{ route('obra_civil.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->is('obra_civil*') ? 'bg-white/10' : '' }}"
                   title="Obra Civil">
                    <span class="text-lg">🏛️</span>
                    <span class="sidebar-text">Obra Civil</span>
                </a>

                <a href="{{ route('costos.materiales.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->routeIs('costos.*') ? 'bg-white/10' : '' }}"
                   title="Costos">
                    <span class="text-lg">$</span>
                    <span class="sidebar-text">Costos</span>
                </a>
                @endif
                @if($canMenu('vehiculos.access'))
                <a href="{{ route('mantenimiento.vehiculos.index') }}"
                class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10"
                title="Vehículos">
                    <span class="text-lg">🚗</span>
                    <span class="sidebar-text">Vehículos</span>
                </a>
                @endif
                  
                <a href="{{ route('maquinas.index') }}"
                class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10"
                title="Maquinas">
                    <span class="text-lg">🚗</span>
                    <span class="sidebar-text">Maquinas</span>
                </a>
                

                @if($canMenu('mantenimiento.access'))
                <a href="{{ route ('mantenimiento.mantenimientos.index')}}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10"
                   title="Mantenimiento">
                    <span class="text-lg">🛠️</span>
                    <span class="sidebar-text">Mantenimiento</span>
                </a>
                @endif
                @if($canMenu('empleados.access'))
                <a href="{{ route('empleados.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10"
                   title="Empleados">
                    <span class="text-lg">👥</span>
                    <span class="sidebar-text">Empleados</span>
                </a>
                @endif
                  @if($canMenu('checadas.access'))
                <a href="{{ route('attendance.logs.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10"
                   title="Empleados">
                    <span class="text-lg">👥</span>
                    <span class="sidebar-text">Checadas</span>
                </a>
                @endif
                @if($canMenu('nomina.access'))
                <a href="{{ route('nomina.generador.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10"
                   title="Nómina">
                    <span class="text-lg">📄</span>
                    <span class="sidebar-text">Nómina</span>
                </a>
                <a href="{{ route('nomina.promedios.index') }}"
                   class="flex items-center gap-3 px-10 py-2 text-xs font-medium hover:bg-white/10 {{ request()->routeIs('nomina.promedios.*') ? 'bg-white/10' : '' }}"
                   title="Promedios de nomina">
                    <span class="text-sm">·</span>
                    <span class="sidebar-text">Promedios</span>
                </a>
                @endif
               @if($canMenu('sat.access'))
<div x-data="{ openSat: false }" class="w-full">

    <!-- Header SAT -->
       @if($canMenu('sat.access'))
    <button @click="openSat = !openSat"
        class="w-full flex items-center justify-between gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10">
        
        <div class="flex items-center gap-3">
            <span class="text-lg">📄</span>
            <span class="sidebar-text">SAT</span>
        </div>

        <svg class="w-4 h-4 transition-transform"
             :class="{ 'rotate-180': openSat }"
             fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>
    @endif

    <!-- Submenu -->
    <div x-show="openSat" x-transition class="ml-10">

        <!-- Empresas -->
          @if($canMenu('sat.empresas.access'))
        <a href="{{ route('sat.empresas.index') }}"
           class="block px-4 py-2 text-sm hover:bg-white/10">
            Empresas
        </a>
          @endif

        <!-- Solicitudes -->
          @if($canMenu('sat.solicitudes.access'))
        <a href="{{ route('sat.descargas.index') }}"
           class="block px-4 py-2 text-sm hover:bg-white/10">
            Solicitudes
        </a>
          @endif

        <!-- CFDIs -->
          @if($canMenu('sat.documentos.access'))
        <a href="{{ route('sat.cfdis.index') }}"
           class="block px-4 py-2 text-sm hover:bg-white/10">
            Documentos
        </a>
          @endif
          @if($canMenu('sat.borradores.access'))
          <a href="{{ route('sat.borradores.index') }}"
             class="block px-4 py-2 rounded-lg hover:bg-blue-900/40 {{ request()->routeIs('sat.borradores.*') ? 'bg-blue-900/60 text-white' : 'text-blue-100' }}">
              Borradores
          </a>
          @endif

          @if($canMenu('sat.facturacion.access'))
        <a href="{{ route('sat.facturacion.index') }}"
            class="block px-4 py-2 rounded-lg hover:bg-blue-900/40 {{ request()->routeIs('sat.facturacion.*') ? 'bg-blue-900/60 text-white' : 'text-blue-100' }}">
                Facturación
            </a>
        <a href="{{ route('sat.notas-credito.index') }}"
            class="block px-4 py-2 rounded-lg hover:bg-blue-900/40 {{ request()->routeIs('sat.notas-credito.*') ? 'bg-blue-900/60 text-white' : 'text-blue-100' }}">
                Notas de crédito
            </a>
          @endif

    </div>
</div>
@endif
                @if($canMenu('giralda.access'))
<div x-data="{ openGiralda: {{ request()->routeIs('giralda.*') || request()->routeIs('reposicion-caja-chica.*') || (request()->routeIs('ordenes_compra.*') && request('area_codigo') === 'GL') ? 'true' : 'false' }} }" class="w-full">
    <button @click="openGiralda = !openGiralda"
        class="w-full flex items-center justify-between gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->routeIs('giralda.*') || request()->routeIs('reposicion-caja-chica.*') || (request()->routeIs('ordenes_compra.*') && request('area_codigo') === 'GL') ? 'bg-white/10' : '' }}">
        <div class="flex items-center gap-3">
            <span class="text-lg">GL</span>
            <span class="sidebar-text">GIRALDA</span>
        </div>
        <svg class="w-4 h-4 transition-transform"
             :class="{ 'rotate-180': openGiralda }"
             fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>
    <div x-show="openGiralda" x-transition class="ml-10">
        <a href="{{ route('giralda.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10">Panel</a>
        <a href="{{ route('giralda.empleados') }}" class="block px-4 py-2 text-sm hover:bg-white/10">Empleados</a>
        <a href="{{ route('giralda.herramienta.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10 {{ request()->routeIs('giralda.herramienta.*') ? 'bg-white/10' : '' }}">Herramienta</a>
        <a href="{{ route('ordenes_compra.index', ['area_codigo' => 'GL']) }}" class="block px-4 py-2 text-sm hover:bg-white/10">Ordenes de compra</a>
        <a href="{{ route('reposicion-caja-chica.index', ['ambito' => 'reposicion_gastos_almacen']) }}" class="block px-4 py-2 text-sm hover:bg-white/10 {{ request()->routeIs('reposicion-caja-chica.*') ? 'bg-white/10' : '' }}">Reposicion caja chica</a>
        @if($canMenu('productos.access'))
        <a href="{{ route('productos.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10">Productos</a>
        @endif
        <a href="{{ route('inventario.stock.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10">Almacen</a>
    </div>
</div>
@endif
                @if($canMenu('huentitan.access'))
<div x-data="{ openHuentitan: {{ request()->routeIs('huentitan.*') || request()->routeIs('inventario.huentitan.*') ? 'true' : 'false' }} }">
    <button @click="openHuentitan = !openHuentitan"
        class="w-full flex items-center justify-between gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->routeIs('huentitan.*') || request()->routeIs('inventario.huentitan.*') ? 'bg-white/10' : '' }}"
        title="HUENTITAN">
        <div class="flex items-center gap-3">
            <span class="text-lg">HT</span>
            <span class="sidebar-text">HUENTITAN</span>
        </div>
        <span class="text-xs sidebar-text" x-text="openHuentitan ? '▲' : '▼'"></span>
    </button>
    <div x-show="openHuentitan" x-transition class="ml-6">
        <a href="{{ route('huentitan.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10 {{ request()->routeIs('huentitan.index') ? 'bg-white/10' : '' }}">Panel</a>
        @if($canMenu('huentitan.empleados.view'))
        <a href="{{ route('huentitan.empleados.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10 {{ request()->routeIs('huentitan.empleados.*') ? 'bg-white/10' : '' }}">Empleados</a>
        @endif
        @if($canMenu('huentitan.productos.view'))
        <a href="{{ route('huentitan.productos.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10 {{ request()->routeIs('huentitan.productos.*') ? 'bg-white/10' : '' }}">Productos</a>
        @endif
        @if($canMenu('huentitan.herramientas.view'))
        <a href="{{ route('huentitan.herramientas.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10 {{ request()->routeIs('huentitan.herramientas.*') ? 'bg-white/10' : '' }}">Herramientas</a>
        @endif
        @if($canMenu('huentitan.inventario.view'))
        <a href="{{ route('huentitan.inventario.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10 {{ request()->routeIs('huentitan.inventario.*') || request()->routeIs('inventario.huentitan.*') ? 'bg-white/10' : '' }}">Inventario</a>
        @endif
        @if($canMenu('huentitan.ordenes_compra.view'))
        <a href="{{ route('huentitan.ordenes-compra.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10 {{ request()->routeIs('huentitan.ordenes-compra.*') ? 'bg-white/10' : '' }}">Orden compras</a>
        @endif
        @if($canMenu('huentitan.ordenes_fabricacion.view'))
        <a href="{{ route('huentitan.ordenes-fabricacion.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10 {{ request()->routeIs('huentitan.ordenes-fabricacion.*') ? 'bg-white/10' : '' }}">Orden fabricacion</a>
        @endif
        @if($canMenu('huentitan.entradas.view'))
        <a href="{{ route('huentitan.entradas.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10 {{ request()->routeIs('huentitan.entradas.*') ? 'bg-white/10' : '' }}">Entradas</a>
        @endif
        @if($canMenu('huentitan.salidas.view'))
        <a href="{{ route('huentitan.salidas.index') }}" class="block px-4 py-2 text-sm hover:bg-white/10 {{ request()->routeIs('huentitan.salidas.*') ? 'bg-white/10' : '' }}">Salidas</a>
        @endif
    </div>
</div>
@endif
            @if($canMenu('programacion_pagos.access'))
     <a href="{{ route('programacion-pagos.index') }}"
            class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 transition-colors"
                title="Programación de pagos">

                <span class="flex items-center justify-center w-6 text-lg">
                    🗓️
                </span>

                <span class="sidebar-text">
                    Programación de pagos
                </span>
            </a>
            <!-- @endif
              @if($canMenu('cajas_chicas.access'))
                <a href="{{ route('cajas-chicas.index') }}"
                class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 transition-colors"
                title="Cajas Chicas / Reposición">

                    <span class="flex items-center justify-center w-6 text-lg">
                        💸
                    </span>

                    <span class="sidebar-text">
                        Cajas chicas
                    </span>
                </a>
            @endif -->
                <a href="{{ route('ordenes_compra.index') }}"
                class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10"
                title="Órdenes de compra">
                    <span class="text-lg">🛒</span>
                    <span class="sidebar-text">Órdenes de compra</span>
                </a>
                <a href="{{ route('pagos-proveedores.index') }}"
                class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->routeIs('pagos-proveedores.*') ? 'bg-white/10' : '' }}"
                title="Pagos a proveedores">
                    <span class="text-lg">💳</span>
                    <span class="sidebar-text">Pagos a proveedores</span>
                </a>

                @if($canMenu('proveedores.access'))    
                 <a href="{{ route('proveedores.index') }}"
                    class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->routeIs('proveedores.*') ? 'bg-white/10' : '' }}"
                    title="Proveedores">

                        <span class="text-lg">🏭</span>
                        <span class="sidebar-text">Proveedores</span>
                    </a>
                @endif

                <!-- @if($canMenu('reportes.access'))
                <a href="{{ route('reportes.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10"
                   title="Reportes">
                    <span class="text-lg">📑</span>
                    <span class="sidebar-text">Reportes</span>
                </a>
                @endif -->
           

                   @if($canMenu('agenda.access'))
                <a href="{{ route('telephony.extensions.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10 {{ request()->routeIs('telephony.*') ? 'bg-white/10' : '' }}"
                   title="Telefonia">
                    <span class="text-lg">TEL</span>
                    <span class="sidebar-text">Telefonia</span>
                </a>
                @endif
                @if($canMenu('empresa.access'))
                <a href="{{ route('empresa_config.edit') }}"
                    class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10"
                    title="Configuración de empresa">
                        <span class="text-lg">🏢</span>
                        <span class="sidebar-text">Empresa</span>
                    </a>
                @endif
                @if($canMenu('usuarios app.access'))
                 <a href="{{ route('usuarios.index') }}"
                   class="flex items-center gap-3 px-6 py-3 text-sm font-medium hover:bg-white/10"
                   title="Usuarios App">
                    <span class="text-lg">👥</span>
                    <span class="sidebar-text">Usuarios App</span>
                </a>
                @endif

                <form method="POST" action="{{ route('logout') }}" class="mt-2 border-t border-white/10 pt-2">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center gap-3 px-6 py-3 text-sm font-medium text-white/80 transition hover:bg-red-500/15 hover:text-red-200"
                        title="Cerrar sesión"
                    >
                        <span class="inline-flex h-6 w-6 items-center justify-center text-white/80">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9l3 3m0 0l-3 3m3-3H3" />
                            </svg>
                        </span>
                        <span class="sidebar-text">Cerrar sesión</span>
                    </button>
                </form>

            </nav>

           {{-- FOOTER OPCIONAL --}}
                <div class="px-6 py-4 text-xs text-white/60 border-t border-white/10">
                    <span class="sidebar-text">v2.0</span>
                    <span class="hidden text-center text-[11px] font-semibold sidebar-version-collapsed">v2.0</span>
                </div>


        </aside>

        {{-- CONTENIDO PRINCIPAL --}}
        <main class="flex-1 min-w-0 h-screen overflow-auto flex flex-col">

            {{-- TOPBAR --}}
            <header class="rivera-nav rivera-topbar sticky top-0 z-40 h-16 flex-shrink-0 bg-white shadow flex items-center justify-between px-6">
                <div class="flex min-w-0 items-center gap-3">
                    {{-- Botón para colapsar/expandir sidebar --}}
                    <button id="sidebar-toggle"
                            aria-controls="sidebar"
                            type="button"
                            class="p-2 rounded-lg border border-slate-200 hover:bg-slate-100">
                        <span class="sr-only">Mostrar/ocultar menú</span>
                        ☰
                    </button>

                    <div class="truncate font-semibold text-lg">
                        @yield('title', 'Dashboard')
                    </div>
                </div>

                <div class="rivera-actions flex shrink-0 items-center gap-4">
                    @include('layouts.theme-toggle')
                    @can('mensajeria.access')
                        @include('messages.envelope')
                    @endcan
                    
                    {{-- NOTIFICACIONES --}}
                    <div class="relative" x-data="{ openNotifications: false }" @click.outside="openNotifications = false">
                        <button @click.stop="openNotifications = !openNotifications" class="relative p-2 text-slate-500 hover:bg-slate-100 rounded-full transition-colors">
                            <span class="text-xl">🔔</span>
                            @if(auth()->user()->unreadNotifications->count() > 0)
                                <span class="absolute top-0 right-0 inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-bold leading-none text-white bg-red-600 rounded-full">
                                    {{ auth()->user()->unreadNotifications->count() }}
                                </span>
                            @endif
                        </button>

                        {{-- Panel de notificaciones --}}
                        <div x-show="openNotifications"
                             x-cloak
                             @click.stop
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             class="rivera-notifications absolute right-0 mt-2 w-80 bg-white border border-slate-200 rounded-xl shadow-xl z-50 overflow-hidden">
                            
                            <div class="p-4 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                                <h3 class="font-semibold text-sm">Notificaciones</h3>
                                <a href="{{ route('notifications.index') }}" class="text-xs text-blue-600 hover:underline">Ver todas</a>
                            </div>

                            <div class="max-h-96 overflow-y-auto">
                                @forelse(auth()->user()->unreadNotifications->take(5) as $notification)
                                    <a href="{{ route('notifications.read', $notification->id) }}" class="block p-4 hover:bg-slate-50 border-b border-slate-50 transition-colors">
                                        <div class="flex gap-3">
                                            <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0 text-sm">
                                                @switch($notification->data['tipo'] ?? '')
                                                    @case('factura_borrador') BF @break
                                                    @case('factura_borrador_autorizado') OK @break
                                                    @case('factura_borrador_listo_facturar') FAC @break
                                                    @case('factura_borrador_rechazado') NO @break
                                                    @case('solicitud_gasto') 💰 @break
                                                    @case('orden_compra') 🛒 @break
                                                    @case('vencimiento_seguro') 🛡️ @break
                                                    @default 🔔
                                                @endswitch
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-xs font-medium text-slate-900 line-clamp-2">
                                                    {{ $notification->data['mensaje'] ?? 'Nueva notificación' }}
                                                </p>
                                                <p class="text-[10px] text-slate-400 mt-1">
                                                    {{ $notification->created_at->diffForHumans() }}
                                                </p>
                                            </div>
                                        </div>
                                    </a>
                                @empty
                                    <div class="p-8 text-center">
                                        <p class="text-sm text-slate-400 italic">No tienes notificaciones pendientes</p>
                                    </div>
                                @endforelse
                            </div>

                            @if(auth()->user()->unreadNotifications->count() > 0)
                                <div class="p-3 bg-slate-50 text-center border-t border-slate-100">
                                    <form action="{{ route('notifications.markAllRead') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-xs text-slate-500 hover:text-slate-700 font-medium">
                                            Marcar todas como leídas
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>

                    @php
                        $headerUser = auth()->user();
                        $headerUserPhoto = $headerUser?->empleado?->foto
                            ? Storage::disk('public')->url(ltrim($headerUser->empleado->foto, '/'))
                            : null;
                    @endphp

                    <div class="relative" x-data="{ open: false, photoFailed: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true"
                            aria-label="Abrir menú de usuario" class="flex items-center gap-2 rounded-lg p-1 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-500">
                    <span class="rivera-user-name max-w-48 truncate text-sm font-medium">{{ $headerUser->name }}</span>
                    @if($headerUserPhoto)
                        <img
                            src="{{ $headerUserPhoto }}"
                            alt="{{ $headerUser->name }}"
                            x-init="photoFailed = $el.complete && !$el.naturalWidth"
                            x-on:error="photoFailed = true"
                            x-show="!photoFailed"
                            class="w-9 h-9 rounded-full object-cover border border-slate-200 shadow-sm"
                        >
                    @endif
                        <div @if($headerUserPhoto) x-cloak x-show="photoFailed" @endif
                             class="w-9 h-9 rounded-full bg-[#0B265A] text-white flex items-center justify-center shadow-sm" aria-label="Avatar de {{ $headerUser->name }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="w-5 h-5">
                                <path d="M16 18a4 4 0 0 0-8 0"/>
                                <circle cx="12" cy="8" r="4"/>
                            </svg>
                        </div>
                    </button>
                    <div x-cloak x-show="open" class="rivera-nav absolute right-0 mt-2 w-56 rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
                        <a href="{{ route('profile.edit') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-100">Mi perfil</a>
                        <a href="{{ route('profile.edit') }}#contrasena" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-100">Cambiar contraseña</a>
                        <a href="{{ route('profile.edit') }}#actividad" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-100">Mi actividad</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100">Cerrar sesión</button>
                        </form>
                    </div>
                    </div>
                </div>
            </header>

            {{-- CONTENIDO DE LA PAGINA --}}
            <div class="rivera-content flex-1 p-6">
                @yield('content')
            </div>

        </main>

    </div>

    {{-- Script para colapsar/expandir sidebar --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('sidebar');
            const toggle  = document.getElementById('sidebar-toggle');

            if (!sidebar || !toggle) return;

            const labels = sidebar.querySelectorAll('.sidebar-text');
            const collapsedVersions = sidebar.querySelectorAll('.sidebar-version-collapsed');
            const mobile = window.matchMedia('(max-width: 767px)');
            const backdrop = document.getElementById('sidebar-backdrop');
            const close = document.getElementById('sidebar-close');
            const main = toggle.closest('main');

            function showMenu(open) {
                sidebar.classList.toggle('mobile-open', open);
                backdrop.hidden = !open;
                main.inert = open;
                toggle.setAttribute('aria-expanded', open || (!mobile.matches && sidebar.classList.contains('w-64')));
                if (open) close.focus();
                else if (mobile.matches) toggle.focus();
            }

            toggle.setAttribute('aria-expanded', !mobile.matches);
            close.addEventListener('click', () => showMenu(false));
            backdrop.addEventListener('click', () => showMenu(false));
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && !backdrop.hidden) showMenu(false);
            });
            mobile.addEventListener('change', () => showMenu(false));

            toggle.addEventListener('click', function () {
                if (mobile.matches) return showMenu(true);
                // Cambiar ancho
                sidebar.classList.toggle('w-64');
                sidebar.classList.toggle('w-20');
                toggle.setAttribute('aria-expanded', sidebar.classList.contains('w-64'));

                // Mostrar / ocultar textos
                labels.forEach(function (el) {
                    el.classList.toggle('hidden');
                });

                collapsedVersions.forEach(function (el) {
                    el.classList.toggle('hidden');
                });
            });
        });
    </script>
    
    @stack('scripts')
    @if (session('success'))
<div
    x-data="{ show: true }"
    x-init="setTimeout(() => show = false, 3000)"
    role="status"
    x-show="show"
    x-transition
    class="fixed top-5 right-5 z-50 bg-green-600 text-white px-4 py-3 rounded-lg shadow-lg flex items-center gap-3"
>
    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
         viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M5 13l4 4L19 7" />
    </svg>

    <span class="text-sm font-medium">
        {{ session('success') }}
    </span>
</div>
@endif

@if (session('error'))
<div
    x-data="{ show: true }"
    x-init="setTimeout(() => show = false, 5000)"
    role="alert"
    x-show="show"
    x-transition
    class="fixed top-5 right-5 z-50 bg-red-600 text-white px-4 py-3 rounded-lg shadow-lg flex items-center gap-3"
>
    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
         viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" />
    </svg>

    <span class="text-sm font-medium">
        {{ session('error') }}
    </span>
</div>
@endif

</body>
</html>

