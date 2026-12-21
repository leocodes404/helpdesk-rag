@props([
    'vista' => 'inicio',
    'helpBtnId' => 'btn-toto-chat-fab',
])
@php
    use App\Support\UiHelper;

    $usuario = auth()->user();
    $rolReal = 'Invitado';
    if ($usuario && $usuario->estado === 'Activo') {
        if ($usuario->esAdmin()) {
            $rolReal = 'Administrador';
        } elseif ($usuario->esSupervisor()) {
            $rolReal = 'Supervisor';
        } elseif ($usuario->esTecnico()) {
            $rolReal = 'Tecnico';
        } else {
            $rolReal = 'Solicitante';
        }
    }

    $rolKey = match ($rolReal) {
        'Administrador' => 'administrador',
        'Supervisor' => 'supervisor',
        'Tecnico' => 'tecnico',
        'Solicitante' => 'solicitante',
        default => 'invitado',
    };

    $subtitulo = match ($rolReal) {
        'Administrador' => 'Guía y gestión · Administrador',
        'Supervisor' => 'Guía operativa · Supervisor',
        'Tecnico' => 'Guía y soporte · Técnico',
        'Solicitante' => 'Guía de uso · Solicitante',
        default => 'Guía de uso · Visitante',
    };

    $saludo = match ($rolReal) {
        'Administrador' => '¡Hola! Soy TOTO. Puedo orientarte sobre tickets, triaje IA, Base de Conocimiento, usuarios, catálogos y el módulo Experimento.',
        'Supervisor' => '¡Hola! Soy TOTO. Pregúntame cómo asignar o cerrar tickets, usar Sugerir con IA, gestionar la Base de Conocimiento o evaluar el Experimento.',
        'Tecnico' => '¡Hola! Soy TOTO. Te ayudo a navegar Atención de Tickets, agregar notas de seguimiento, usar el Asistente RAG y documentar soluciones.',
        'Solicitante' => '¡Hola! Soy TOTO. Pregúntame cómo registrar un ticket, adjuntar evidencias o consultar el avance de tu solicitud.',
        default => '¡Hola! Soy TOTO, tu guía de HelpDesk RAG. Pregúntame cómo registrar un ticket, hacer seguimiento o crear tu cuenta.',
    };

    $chips = match ($rolReal) {
        'Tecnico' => [
            '¿Cómo resuelvo un ticket?',
            '¿Cómo funciona el Asistente RAG?',
            '¿Cómo agrego una nota de seguimiento?',
        ],
        'Supervisor', 'Administrador' => [
            '¿Cómo asigno o cierro un ticket?',
            '¿Cómo uso el módulo Experimento?',
            '¿Cómo creo un artículo en KB?',
        ],
        default => [
            '¿Cómo registro un ticket?',
            '¿Cómo consultar mi ticket?',
            '¿Qué archivos puedo adjuntar?',
        ],
    };
@endphp

<div class="toto-chat-widget"
     id="toto-chat-widget"
     data-chat-url="{{ route('api.toto.chat') }}"
     data-csrf-token="{{ csrf_token() }}"
     data-vista="{{ $vista }}"
     data-rol-key="{{ $rolKey }}"
     data-saludo="{{ $saludo }}">

    <section id="toto-chat-window"
             class="toto-chat-window oculto"
             role="dialog"
             aria-label="Mini-chat guía TOTO">
        <header class="toto-chat-header">
            <div class="toto-chat-header-info">
                <img src="{{ UiHelper::asset('assets/img/toto-asistente.png') }}"
                     alt="TOTO"
                     class="toto-chat-avatar">
                <div class="toto-chat-title-wrap">
                    <h3 class="toto-chat-title">TOTO · Guía HelpDesk</h3>
                    <p class="toto-chat-subtitle">{{ $subtitulo }}</p>
                </div>
            </div>
            <div class="toto-chat-header-actions">
                <button type="button"
                        id="btn-toto-chat-clear"
                        class="toto-chat-header-btn"
                        title="Limpiar conversación">Limpiar</button>
                <button type="button"
                        id="btn-toto-chat-close"
                        class="toto-chat-header-btn toto-chat-close-btn"
                        aria-label="Cerrar mini-chat">&times;</button>
            </div>
        </header>

        <div id="toto-chat-body" class="toto-chat-body" aria-live="polite"></div>

        <div id="toto-chat-chips" class="toto-chat-chips" aria-label="Preguntas rápidas">
            @foreach ($chips as $pregunta)
                <button type="button"
                        class="toto-chat-chip"
                        data-pregunta="{{ $pregunta }}">{{ $pregunta }}</button>
            @endforeach
        </div>

        <form id="toto-chat-form" class="toto-chat-form" autocomplete="off">
            <input type="text"
                   id="toto-chat-input"
                   class="toto-chat-input"
                   maxlength="400"
                   placeholder="Pregúntale a TOTO cómo usar la web..."
                   aria-label="Escribe tu consulta para TOTO">
            <button type="submit"
                    id="toto-chat-send"
                    class="toto-chat-send"
                    aria-label="Enviar mensaje">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="22" y1="2" x2="11" y2="13"></line>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                </svg>
            </button>
        </form>
    </section>

    <button type="button"
            id="{{ $helpBtnId }}"
            class="toto-chat-fab"
            aria-expanded="false"
            aria-controls="toto-chat-window"
            aria-label="Abrir mini-chat guía TOTO"
            title="¿Necesitas ayuda? Pregúntale a TOTO">
        <img src="{{ UiHelper::asset('assets/img/toto-asistente.png') }}"
             alt="TOTO Guía HelpDesk"
             class="toto-chat-fab-img">
        <span class="toto-chat-fab-badge" aria-hidden="true">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            </svg>
        </span>
    </button>
</div>

@once
    <script src="{{ UiHelper::asset('assets/js/toto-chat.js') }}"></script>
@endonce
