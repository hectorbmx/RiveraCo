<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    @include('layouts.theme')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Reporte')</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body class="rivera-page bg-gray-50">
    <div class="rivera-content p-4">
        @yield('content')
    </div>
</body>
</html>
