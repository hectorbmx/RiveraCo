{{-- resources/views/layouts/guest.blade.php --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    @include('layouts.theme')
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ config('app.name', 'Rivera Construcciones') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased bg-[#0B265A] text-slate-100">
    <div class="rivera-nav absolute right-4 top-3 z-40 rounded-full bg-white shadow print:hidden">
        @include('layouts.theme-toggle')
    </div>
    @if(request()->routeIs('login'))
        {{ $slot }}
    @else
        <main class="rivera-content flex min-h-screen items-center justify-center px-4 py-16">
            <div class="w-full max-w-md rounded-3xl bg-white px-5 py-8 text-slate-900 shadow-xl sm:px-8">
                {{ $slot }}
            </div>
        </main>
    @endif
</body>
</html>
