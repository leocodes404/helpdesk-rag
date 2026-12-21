@php
    use App\Support\UiHelper;
@endphp
<aside class="barra-lateral barra-rail" id="barra-lateral">
    <div class="logo-erp">
        <a href="{{ route('inicio') }}" class="logo-erp-link" title="HelpDesk RAG - Ir al inicio">
            <img src="{{ UiHelper::asset('assets/img/LogoHelpDesk.png') }}" alt="HelpDesk RAG" class="logo-rail-icon">
            <span class="logo-rail-brand">
                <strong class="logo-rail-title">HelpDesk <span>RAG</span></strong>
                <span class="rol-badge" id="rol-actual">{{ $rolNombre }}</span>
            </span>
        </a>
    </div>

    <nav class="menu-navegacion" aria-label="Menú del panel">
        <ul>
            <li class="nav-section-label">General</li>
            <li>
                <a href="#modulo-principal" class="nav-link activo" data-nav-title="Principal">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5L12 3l9 7.5"></path><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"></path></svg>
                    <span>Principal</span>
                </a>
            </li>

            @if ($esSolicitante)
                <li class="nav-section-label">Solicitudes</li>
                <li>
                    <a href="#modulo-mis-tickets" class="nav-link" data-nav-title="Mis Tickets">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                        <span>Mis Tickets</span>
                        <span class="nav-count-pill">{{ $tickets->count() }}</span>
                    </a>
                </li>
            @endif

            @if ($esSupervisor)
                <li class="nav-section-label">Operación TI</li>
                <li>
                    <a href="#modulo-supervisor" class="nav-link" data-nav-title="Bandeja y Asignación">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path></svg>
                        <span>Bandeja y Asignación</span>
                        <span class="nav-count-pill">{{ $tickets->count() }}</span>
                    </a>
                </li>
                <li>
                    <a href="#modulo-historial" class="nav-link" data-nav-title="Historial de Estados">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        <span>Historial de Estados</span>
                    </a>
                </li>
                <li class="nav-section-label">Conocimiento</li>
                <li>
                    <a href="#modulo-conocimiento" class="nav-link" data-nav-title="Base de Conocimiento">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                        <span>Base de Conocimiento</span>
                    </a>
                </li>
                <li>
                    <a href="#modulo-experimento" class="nav-link" data-nav-title="Experimento RAG">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6"></path><path d="M10 3v6.5L4.5 19a2 2 0 0 0 1.7 3h11.6a2 2 0 0 0 1.7-3L14 9.5V3"></path><path d="M8.5 14h7"></path></svg>
                        <span>Experimento RAG</span>
                        <span class="nav-count-pill">{{ $casosExperimento->count() }}</span>
                    </a>
                </li>
            @endif

            @if ($esTecnico)
                <li class="nav-section-label">Soporte Técnico</li>
                <li>
                    <a href="#modulo-tecnico" class="nav-link" data-nav-title="Mis Tickets y Atención">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
                        <span>Mis Tickets y Atención</span>
                        @if ($abiertos > 0)
                            <span class="nav-count-pill nav-count-pill--warn" title="Pendientes">{{ $abiertos }}</span>
                        @else
                            <span class="nav-count-pill">{{ $tickets->count() }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-section-label">Conocimiento</li>
                <li>
                    <a href="#modulo-conocimiento" class="nav-link" data-nav-title="Base de Conocimiento">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                        <span>Base de Conocimiento</span>
                    </a>
                </li>
            @endif

            @if ($esAdmin)
                <li class="nav-section-label">Operación TI</li>
                <li>
                    <a href="#modulo-supervisor" class="nav-link" data-nav-title="Bandeja y Asignación">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path></svg>
                        <span>Bandeja y Asignación</span>
                        @if ($sinAsignarCount > 0)
                            <span class="nav-count-pill nav-count-pill--warn" title="Sin asignar">{{ $sinAsignarCount }}</span>
                        @else
                            <span class="nav-count-pill">{{ $tickets->count() }}</span>
                        @endif
                    </a>
                </li>
                <li>
                    <a href="#modulo-tecnico" class="nav-link" data-nav-title="Atención y Resolución">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
                        <span>Atención y Resolución</span>
                        <span class="nav-count-pill">{{ $tickets->count() }}</span>
                    </a>
                </li>
                <li class="nav-section-label">Administración</li>
                <li>
                    <a href="#modulo-catalogos" class="nav-link" data-nav-title="Servicios y Categorías">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                        <span>Servicios y Categorías</span>
                    </a>
                </li>
                <li>
                    <a href="#modulo-usuarios" class="nav-link" data-nav-title="Usuarios y Roles">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        <span>Usuarios y Roles</span>
                        <span class="nav-count-pill">{{ $usuarios->count() }}</span>
                    </a>
                </li>
                <li>
                    <a href="#modulo-historial" class="nav-link" data-nav-title="Historial de Estados">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                        <span>Historial de Estados</span>
                    </a>
                </li>
                <li class="nav-section-label">Conocimiento</li>
                <li>
                    <a href="#modulo-conocimiento" class="nav-link" data-nav-title="Base de Conocimiento">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                        <span>Base de Conocimiento</span>
                    </a>
                </li>
                <li>
                    <a href="#modulo-experimento" class="nav-link" data-nav-title="Experimento RAG">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3h6"></path><path d="M10 3v6.5L4.5 19a2 2 0 0 0 1.7 3h11.6a2 2 0 0 0 1.7-3L14 9.5V3"></path><path d="M8.5 14h7"></path></svg>
                        <span>Experimento RAG</span>
                        <span class="nav-count-pill">{{ $casosExperimento->count() }}</span>
                    </a>
                </li>
            @endif
        </ul>
    </nav>

    <div class="pie-barra">
        <a href="{{ route('inicio') }}" class="btn-portal-secundario" title="Portal Público">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
            <span class="pie-btn-label">Portal Público</span>
        </a>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn-salir" title="Cerrar Sesión">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                <span class="pie-btn-label">Cerrar Sesión</span>
            </button>
        </form>
    </div>
</aside>
