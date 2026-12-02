<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · ZMyTrack</title>
    <link rel="stylesheet" href="{{ asset('css/zmytrack.css') }}">
    <script src="{{ asset('js/zmytrack.js') }}" defer></script>
</head>
<body>
    <header class="site-header">
        <nav class="container" aria-label="Principal">
            <a class="brand" href="{{ route('trackers.index') }}">ZMyTrack</a>
            <div class="nav-links">
                @foreach (['trackers.index' => 'Biblioteca', 'library.activity' => 'Actividad', 'library.statistics' => 'Estadísticas', 'library.settings' => 'Configuración'] as $route => $label)
                    @php($active = request()->routeIs($route === 'trackers.index' ? 'trackers.*' : $route))
                    <a href="{{ route($route) }}" @if($active) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </div>
        </nav>
    </header>

    <main class="container page">
        @if (session('success'))
            <p class="notice" role="status">{{ session('success') }}</p>
        @endif

        @yield('content')
    </main>
</body>
</html>
