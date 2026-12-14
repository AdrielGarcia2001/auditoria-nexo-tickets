<!DOCTYPE html>
<html lang="es" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#070b14">
    <meta name="description" content="SIGO-NEXO · Sistema Integrado de Gestión Operativa. Auditoría en tiempo real, control de tickets con SLA y gestión de cuadrillas técnicas en campo.">
    <title>@yield('title', 'SIGO-NEXO · Gestión Operativa')</title>
    <link rel="icon" type="image/svg+xml" href="/images/sigo-nexo-mark.svg">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <script>
        (function () {
            var t = null;
            try {
                t = localStorage.getItem('nexo-theme');
                if (!t) {
                    var legacy = localStorage.getItem('sigo-tema');
                    if (legacy) {
                        t = legacy === 'claro' ? 'light' : 'dark';
                        localStorage.setItem('nexo-theme', t);
                        localStorage.removeItem('sigo-tema');
                    }
                }
            } catch (e) {}
            if (t !== 'light') document.documentElement.classList.add('dark');
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700;12..96,800&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('head')
</head>
<body class="min-h-full bg-white text-slate-800 antialiased dark:bg-night-900 dark:text-slate-200">
    @yield('content')
    @livewireScripts
    <script>
        window.nexoToggleTheme = function () {
            var isDark = document.documentElement.classList.toggle('dark');
            try { localStorage.setItem('nexo-theme', isDark ? 'dark' : 'light'); } catch (e) {}
        };
    </script>
    @stack('scripts')
</body>
</html>
