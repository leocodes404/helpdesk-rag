@php
    use App\Support\UiHelper;

    $totoPopoverImg = ($abiertos === 0 && $resueltos > 0)
        ? 'assets/img/toto-feliz.png'
        : ($abiertos > 0 ? 'assets/img/robot-cuerpo-completo.png' : 'assets/img/toto-asistente.png');
    $totoPopoverTitulo = ($abiertos === 0 && $resueltos > 0)
        ? '¡Todo al día, ' . $primerNombre . '!'
        : 'Hola, soy TOTO';
    $totoPopoverTexto = $abiertos > 0
        ? "Tienes {$abiertos} ticket(s) abiertos esperando atención. Haz clic en el botón para ir directo."
        : 'Estoy aquí para guiarte en tu gestión operativa de tickets.';
    $totoCtaModulo = ($esAdmin || $esTecnico) ? 'modulo-tecnico' : $moduloTicketsPrincipal;
    $totoCtaTexto  = ($esAdmin || $esTecnico) ? 'Ir a Atención de Tickets' : 'Ir a Mis Tickets';
    if ($esSupervisor) {
        $totoCtaModulo = 'modulo-supervisor';
        $totoCtaTexto  = 'Ir a Bandeja';
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Panel de Gestión - HelpDesk</title>
    <link rel="icon" type="image/png" href="{{ UiHelper::asset('assets/img/LogoHelpDesk.png') }}">

    <script>
        (function() {
            const saved = localStorage.getItem('helpdesk-theme');
            const theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <link rel="stylesheet" href="{{ UiHelper::asset('assets/css/theme.css') }}">
    <link rel="stylesheet" href="{{ UiHelper::asset('assets/css/panel.css') }}">
    <link rel="stylesheet" href="{{ UiHelper::asset('assets/css/toto-errores.css') }}">
    <style>
        .kb-filtros-barra {
            display: grid;
            grid-template-columns: minmax(220px, 1.8fr) repeat(3, minmax(140px, 1fr)) auto;
            gap: 10px;
            align-items: center;
            margin-bottom: 14px;
            padding: 12px 14px;
            border-radius: 14px;
            background: var(--bg-alt);
            border: 1px solid var(--border-subtle);
        }
        .kb-filtros-barra select {
            width: 100%;
            min-height: 40px;
            padding: 8px 10px;
            border-radius: 10px;
            border: 1px solid var(--border-subtle);
            background: var(--bg-card);
            color: var(--text-primary);
            font-size: 0.88rem;
        }
        .kb-version-pill {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            background: rgba(37, 99, 235, 0.12);
            color: var(--brand-primary);
        }
        .kb-acciones-cell {
            display: flex;
            gap: 6px;
            align-items: center;
            flex-wrap: wrap;
        }
        .btn-sm-inline {
            padding: 6px 11px !important;
            font-size: 0.8rem !important;
            min-height: 32px !important;
        }
        .panel-dialog--lg {
            max-width: 720px;
            width: min(94vw, 720px);
        }
        .kb-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .kb-modal-meta, .kb-modal-palabras {
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin: 6px 0 12px;
        }
        .kb-contenido-lectura {
            white-space: pre-wrap;
            line-height: 1.6;
            font-size: 0.92rem;
            padding: 14px;
            border-radius: 12px;
            background: var(--bg-alt);
            border: 1px solid var(--border-subtle);
            color: var(--text-primary);
            max-height: 48vh;
            overflow-y: auto;
        }
        .btn-ia-sutil {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 14px;
            border-radius: 10px;
            border: 1px solid rgba(37, 99, 235, 0.35);
            background: rgba(37, 99, 235, 0.1);
            color: var(--brand-primary);
            font-weight: 600;
            font-size: 0.88rem;
            cursor: pointer;
            transition: transform 0.15s ease, background 0.15s ease;
        }
        .btn-ia-sutil:hover {
            background: rgba(37, 99, 235, 0.18);
            transform: translateY(-1px);
        }
        .ia-error-banner {
            padding: 11px 14px;
            border-radius: 12px;
            margin-bottom: 12px;
            font-size: 0.88rem;
            font-weight: 500;
            color: #b91c1c;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.35);
        }
        [data-theme="dark"] .ia-error-banner {
            color: #fca5a5;
        }
        .ia-sugerencia-triaje {
            padding: 14px 16px;
            border-radius: 14px;
            margin-bottom: 16px;
            background: var(--bg-alt);
            border: 1px solid rgba(37, 99, 235, 0.3);
        }
        .ia-sugerencia-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
        }
        .ia-sugerencia-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 10px;
        }
        .ia-sugerencia-causa {
            margin: 0 0 10px;
            font-size: 0.88rem;
            color: var(--text-secondary);
            line-height: 1.5;
        }
        .ia-sugerencia-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }
        .ia-resultado-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            align-items: center;
            margin-bottom: 10px;
        }
        .ia-meta-chip {
            display: inline-flex;
            align-items: center;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            background: var(--bg-alt);
            border: 1px solid var(--border-subtle);
            color: var(--text-secondary);
        }
        .ia-cat-sugerida {
            font-size: 0.86rem;
            color: var(--text-secondary);
            margin: 0 0 10px;
        }
        .ia-pasos-lista {
            margin: 6px 0 12px;
            padding-left: 18px;
            display: grid;
            gap: 6px;
            font-size: 0.88rem;
            color: var(--text-primary);
            line-height: 1.45;
        }
        .ia-fuentes-bloque {
            margin-top: 8px;
        }
        .ia-fuentes-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 6px;
        }
        .ia-fuente-chip {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            background: rgba(6, 182, 212, 0.14);
            color: var(--brand-primary);
            border: 1px solid rgba(6, 182, 212, 0.35);
        }
        .ia-veredicto-wrap {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid var(--border-subtle);
        }
        .ia-veredicto-pill {
            margin-top: 8px;
            padding: 8px 10px;
            border-radius: 10px;
            font-size: 0.82rem;
            font-weight: 600;
            background: rgba(16, 185, 129, 0.12);
            color: #047857;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        [data-theme="dark"] .ia-veredicto-pill {
            color: #6ee7b7;
        }
        .ia-historial-ticket {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid var(--border-subtle);
        }
        .ia-historial-ticket h4 {
            margin: 0 0 8px;
            font-size: 0.88rem;
            color: var(--text-secondary);
        }
        .ia-historial-lista {
            display: grid;
            gap: 8px;
        }
        .ia-historial-item {
            padding: 9px 11px;
            border-radius: 10px;
            background: var(--bg-alt);
            border: 1px solid var(--border-subtle);
            font-size: 0.8rem;
            color: var(--text-secondary);
        }
        .ia-historial-item strong {
            color: var(--text-primary);
        }
        @media (max-width: 900px) {
            .kb-filtros-barra {
                grid-template-columns: 1fr;
            }
            .ia-sugerencia-grid {
                grid-template-columns: 1fr;
            }
        }
        .exp-barra-progreso-card,
        .exp-bloque-card {
            padding: 18px 20px;
            border-radius: 16px;
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            margin-bottom: 18px;
        }
        .exp-progreso-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 10px;
        }
        .exp-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }
        .exp-kpi-card {
            padding: 16px;
            border-radius: 16px;
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
        }
        .exp-kpi-compare {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        .exp-kpi-col {
            padding: 10px;
            border-radius: 10px;
            background: var(--bg-alt);
            border: 1px solid var(--border-subtle);
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        .exp-kpi-col--rag {
            border-color: rgba(37, 99, 235, 0.35);
            background: rgba(37, 99, 235, 0.06);
        }
        .exp-kpi-col small {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--text-secondary);
        }
        .exp-kpi-col strong {
            font-size: 1.15rem;
            color: var(--text-primary);
        }
        .exp-filtros-barra {
            display: grid;
            grid-template-columns: auto minmax(180px, 1fr) minmax(180px, 1.2fr);
            gap: 10px;
            align-items: center;
            margin-bottom: 14px;
            padding: 12px 14px;
            border-radius: 14px;
            background: var(--bg-alt);
            border: 1px solid var(--border-subtle);
        }
        .exp-filtros-barra select {
            width: 100%;
            min-height: 40px;
            padding: 8px 10px;
            border-radius: 10px;
            border: 1px solid var(--border-subtle);
            background: var(--bg-card);
            color: var(--text-primary);
            font-size: 0.88rem;
        }
        .panel-dialog--xl {
            max-width: 1080px;
            width: min(96vw, 1080px);
        }
        .exp-modal-desc {
            font-size: 0.9rem;
            color: var(--text-secondary);
            margin: 0 0 12px;
            line-height: 1.5;
        }
        .exp-patron-esperado {
            padding: 12px 14px;
            border-radius: 12px;
            background: var(--bg-alt);
            border: 1px solid var(--border-subtle);
            margin-bottom: 14px;
            font-size: 0.86rem;
        }
        .exp-patron-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
        }
        .exp-compare-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }
        .exp-compare-col {
            padding: 14px;
            border-radius: 14px;
            background: var(--bg-alt);
            border: 1px solid var(--border-subtle);
        }
        .exp-compare-col--rag {
            border-color: rgba(37, 99, 235, 0.35);
        }
        .exp-compare-col-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
        }
        .exp-compare-col-head h4 {
            margin: 0;
            font-size: 0.94rem;
        }
        .exp-sug-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            font-size: 0.82rem;
            margin-bottom: 10px;
        }
        .exp-lbl-mini {
            margin: 8px 0 4px;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: var(--text-secondary);
        }
        .exp-checks-grid {
            display: grid;
            gap: 6px;
            margin-top: 6px;
        }
        .exp-check-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            cursor: pointer;
            color: var(--text-primary);
        }
        .exp-check-item input[type="checkbox"] {
            width: 16px;
            height: 16px;
            margin: 0;
        }
        @media (max-width: 1100px) {
            .exp-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .exp-filtros-barra {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 768px) {
            .exp-kpi-grid,
            .exp-compare-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="erp-layout"
      data-rol="{{ $rolNorm }}"
      data-modulo-tickets="{{ $moduloTicketsPrincipal }}">

    <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>

    @include('erp.partials.sidebar')

    <div class="area-principal">
        <header class="cabecera-erp">
            <div class="cabecera-izq">
                <button type="button" class="btn-menu-movil" id="btn-menu-movil" aria-label="Abrir menú lateral">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>

                <div class="cabecera-contexto" aria-label="Ubicación actual">
                    <span class="contexto-rol">{{ $rolNombre }}</span>
                    <span class="contexto-sep" aria-hidden="true">/</span>
                    <span class="contexto-modulo" id="cabecera-modulo-actual">Principal</span>
                </div>

                <div class="buscador-rapido">
                    <form onsubmit="return false;" id="form-buscador-rapido">
                        <svg class="buscador-icono" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" name="codigo_ticket" id="input-buscador-rapido" placeholder="Buscar N° de ticket, asunto o servicio...">
                        <button type="submit">Buscar</button>
                    </form>
                </div>
            </div>

            <div class="cabecera-der">
                <button type="button" class="theme-toggle-btn panel-theme-btn" aria-label="Cambiar entre modo claro y oscuro" aria-pressed="false" title="Cambiar tema">
                    <svg class="theme-icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
                    <svg class="theme-icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                </button>

                <div class="datos-sesion">
                    <span class="avatar-usuario" aria-hidden="true">{{ $iniciales }}</span>
                    <span id="nombre-usuario">{{ $nombreUsuario }}</span>
                </div>
            </div>
        </header>

        <main class="contenedor-modulos">
            @if (session('panel_exito'))
                <div class="panel-alerta panel-alerta-exito" role="status">
                    <div class="panel-alerta-izq">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <span>{{ session('panel_exito') }}</span>
                    </div>
                    <button type="button" class="panel-alerta-cerrar" aria-label="Cerrar alerta">&times;</button>
                </div>
            @endif

            @include('erp.partials.resumen')

            @if ($esAdmin || $esSupervisor)
                @include('erp.partials.bandeja')
            @endif

            @if ($esAdmin || $esTecnico)
                @include('erp.partials.atencion')
            @endif

            @if ($esAdmin || $esSupervisor || $esTecnico)
                @include('erp.partials.conocimiento')
            @endif

            @if ($esAdmin)
                @include('erp.partials.catalogos')
                @include('erp.partials.usuarios')
            @endif

            @if ($esAdmin || $esSupervisor)
                @include('erp.partials.historial')
                @include('erp.partials.experimento')
            @endif
        </main>
    </div>

    <!-- Modal de búsqueda rápida -->
    <dialog id="modal-busqueda" class="panel-dialog">
        <h3>Búsqueda de Incidencias</h3>
        <p id="mensaje-busqueda">Escribe un código, asunto o servicio para ubicar tus tickets.</p>
        <div id="resultados-busqueda-lista" class="resultados-busqueda-lista"></div>
        <button type="button" class="btn-primario" onclick="document.getElementById('modal-busqueda').close();" style="width: 100%;">Cerrar</button>
    </dialog>

    <div class="toto-widget" id="toto-panel-widget">
        <div id="toto-idle-bubble" class="toto-speech-bubble oculto-colapsado" role="status" aria-live="polite" aria-hidden="true">
            <span class="toto-speech-icon" aria-hidden="true">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            </span>
            <p class="toto-speech-text" id="toto-idle-bubble-text">¿Necesitas una mano? Haz clic en TOTO o arrástrame donde prefieras.</p>
            <button type="button" class="toto-speech-close" id="btn-cerrar-toto-idle" aria-label="Cerrar sugerencia">&times;</button>
        </div>

        <div class="toto-popover oculto" id="toto-panel-popover" role="dialog" aria-label="Guía rápida TOTO">
            <div class="toto-popover-top">
                <img src="{{ UiHelper::asset($totoPopoverImg) }}" alt="TOTO" class="toto-popover-img">
                <div>
                    <p class="toto-popover-title">{{ $totoPopoverTitulo }}</p>
                    <p class="toto-popover-text">{{ $totoPopoverTexto }}</p>
                </div>
            </div>
            <div class="toto-popover-actions">
                <button type="button" class="toto-popover-close" id="btn-cerrar-toto">Cerrar</button>
                <button type="button" class="btn-primario" id="btn-toto-ir" data-goto-module="{{ $totoCtaModulo }}">
                    {{ $totoCtaTexto }}
                </button>
            </div>
        </div>

        <button type="button" class="toto-fab" id="btn-toto-fab" aria-expanded="false" aria-controls="toto-panel-popover" title="Clic para guía rápida o arrastra para mover">
            <img src="{{ UiHelper::asset('assets/img/ayuda-bot.png') }}" alt="Abrir guía TOTO">
        </button>
    </div>

    @if (session('flash_error'))
        <x-toto-error
            :tipo="session('flash_error_tipo', 'validacion')"
            :titulo="session('flash_error_titulo', 'Ocurrió un inconveniente')"
            :mensaje="session('flash_error')"
            :codigo-badge="session('flash_error_badge')"
            variante="modal"
        />
    @endif

    <script>
        window.HELPDESK_TICKETS = @json($ticketsJs);
        window.HELPDESK_EXPERIMENTO_CASOS = @json($casosExperimentoJs ?? []);
        window.HELPDESK_ROUTES = {
            evidenciaTemplate: @json(route('panel.evidencias.ver', ['evidencia' => '__ID__'])),
            iaRecomendar: @json(route('panel.ia.recomendar')),
            iaDecisionTemplate: @json(route('panel.ia.decision', ['evaluacion' => '__ID__'])),
            iaClasificar: @json(route('panel.ia.clasificar')),
            conocimientoStore: @json(route('panel.conocimiento.store')),
            conocimientoUpdateTemplate: @json(route('panel.conocimiento.update', ['articulo' => '__ID__'])),
            expEjecutarTemplate: @json(route('panel.experimento.ejecutar', ['caso' => '__ID__'])),
            expCalificarTemplate: @json(route('panel.experimento.calificar', ['evaluacion' => '__ID__']))
        };
    </script>
    <script src="{{ UiHelper::asset('assets/js/theme.js') }}"></script>
    <script src="{{ UiHelper::asset('assets/js/app.js') }}"></script>
    <script src="{{ UiHelper::asset('assets/js/toto-errores.js') }}"></script>
</body>
</html>
