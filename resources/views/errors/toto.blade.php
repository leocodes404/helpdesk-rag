@php
    use App\Support\UiHelper;

    $codigoHttp = isset($codigoHttp) ? (int) $codigoHttp : 500;
    $meta = UiHelper::catalogoErrorHttp($codigoHttp);
    $tipoToto = $tipoToto ?? $meta['tipo'];
    $etiquetaError = $etiquetaError ?? $meta['badge'];
    $tituloError = $tituloError ?? $meta['titulo'];
    $mensajeError = $mensajeError ?? $meta['mensaje'];
    $haySesion = auth()->check();
    $rutaAccion = $haySesion ? route('panel') : route('inicio');
    $textoAccion = $haySesion ? 'Volver al panel' : 'Volver al inicio';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error {{ $codigoHttp }} - HelpDesk</title>
    <link rel="icon" type="image/png" href="{{ UiHelper::asset('assets/img/LogoHelpDesk.png') }}">

    <script>
        (function() {
            const saved = localStorage.getItem('helpdesk-theme');
            const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <link rel="stylesheet" href="{{ UiHelper::asset('assets/css/theme.css') }}">
    <link rel="stylesheet" href="{{ UiHelper::asset('assets/css/estilos.css') }}">
    <link rel="stylesheet" href="{{ UiHelper::asset('assets/css/toto-errores.css') }}">
</head>
<body class="pagina-publica">
    <svg class="public-bg-curves" viewBox="0 0 1440 900" preserveAspectRatio="none" aria-hidden="true">
        <path d="M-40 160 C 160 220, 220 420, 40 620 C -20 690, 80 820, 220 880" fill="none" stroke="#2456B8" stroke-opacity="0.16" stroke-width="2" />
        <path d="M1480 140 C 1280 220, 1240 430, 1410 610 C 1470 680, 1360 820, 1220 880" fill="none" stroke="#2456B8" stroke-opacity="0.16" stroke-width="2" />
    </svg>

    <header class="seguimiento-topbar">
        <div class="seguimiento-topbar-inner">
            <a href="{{ route('inicio') }}" class="topbar-brand topbar-brand-lg" title="HelpDesk">
                <img src="{{ UiHelper::asset('assets/img/LogoTitulo.png') }}" alt="HelpDesk" class="logo-light">
                <img src="{{ UiHelper::asset('assets/img/LogoTitulo-dark.png') }}" alt="HelpDesk" class="logo-dark">
            </a>

            <button type="button" class="theme-toggle-btn theme-pill-switch" aria-label="Cambiar tema claro u oscuro" aria-pressed="false" title="Cambiar tema">
                <span class="theme-switch-thumb" aria-hidden="true">
                    <svg class="theme-icon-sun" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line>
                        <line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                    </svg>
                    <svg class="theme-icon-moon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                </span>
                <span class="theme-switch-text">Light Mode</span>
            </button>
        </div>
    </header>

    <main class="contenedor-publico contenedor-seguimiento">
        <x-toto-error
            :tipo="$tipoToto"
            :titulo="$tituloError"
            :mensaje="$mensajeError"
            :codigo-badge="$etiquetaError"
            variante="hero"
        >
            <a href="{{ $rutaAccion }}" class="btn-google">{{ $textoAccion }}</a>
            <button type="button" class="btn-blanco-secundario" onclick="window.location.reload();">Reintentar</button>
            @if ($haySesion)
                <a href="{{ route('inicio') }}" class="btn-blanco-secundario">Ir al inicio</a>
            @endif
        </x-toto-error>
    </main>

    <script src="{{ UiHelper::asset('assets/js/theme.js') }}"></script>
</body>
</html>
