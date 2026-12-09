<?php
// includes/toto_error.php - Componente PHP reutilizable para renderizar errores animados con TOTO

declare(strict_types=1);

/**
 * Normaliza el tipo de error de TOTO a uno de los 6 modos soportados.
 */
function normalizar_tipo_toto(string $tipo): string {
    $norm = strtolower(trim($tipo));
    $permitidos = ['http', '403', 'auth', 'validacion', 'bd', 'servidor'];
    return in_array($norm, $permitidos, true) ? $norm : 'servidor';
}

/**
 * Devuelve el SVG de TOTO configurado para el modo solicitado con IDs de clipPath únicos.
 */
function render_toto_svg(string $tipo, string $codigoHttp = '404'): string {
    static $contador = 0;
    $contador++;

    $tipoSeguro   = normalizar_tipo_toto($tipo);
    $modoClase    = 'modo-' . $tipoSeguro;
    $codigoSeguro = htmlspecialchars($codigoHttp, ENT_QUOTES, 'UTF-8');
    $clipCabeza   = 'clip-cabeza-err-' . $contador;
    $clipCuerpo   = 'clip-cuerpo-err-' . $contador;

    return <<<SVG
<svg class="toto-svg {$modoClase}" viewBox="0 0 360 480" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="TOTO indicando estado de error">
    <defs>
        <clipPath id="{$clipCabeza}">
            <rect x="118" y="136" width="124" height="118" rx="38" />
        </clipPath>
        <clipPath id="{$clipCuerpo}">
            <path d="M 126 276 Q 180 272 234 276 C 238 330 228 422 180 422 C 132 422 122 330 126 276 Z" />
        </clipPath>
    </defs>

    <g class="robot-sombra">
        <ellipse class="sombra-ext" cx="180" cy="450" rx="64" ry="9" />
        <ellipse class="sombra-int" cx="180" cy="450" rx="34" ry="5" />
    </g>

    <g class="icono-error ico-http">
        <rect x="128" y="30" width="104" height="50" rx="16" fill="#4f46e5" />
        <polygon points="172,80 188,80 180,92" fill="#4f46e5" />
        <text class="toto-codigo-http" x="180" y="63" text-anchor="middle" fill="#ffffff" font-size="25" font-weight="800" font-family="system-ui, sans-serif">{$codigoSeguro}</text>
        <text x="246" y="42" fill="#6366f1" font-size="26" font-weight="800" font-family="system-ui, sans-serif">?</text>
    </g>

    <g class="icono-error ico-auth">
        <path d="M 162 52 V 40 A 18 18 0 0 1 198 40 V 52" fill="none" stroke="#dc2626" stroke-width="8" stroke-linecap="round" />
        <rect x="150" y="50" width="60" height="44" rx="12" fill="#dc2626" />
        <circle cx="180" cy="68" r="6" fill="#ffffff" />
        <rect x="177" y="72" width="6" height="11" rx="3" fill="#ffffff" />
    </g>

    <g class="icono-error ico-403">
        <path d="M 180 22 L 214 36 V 60 C 214 80 198 94 180 100 C 162 94 146 80 146 60 V 36 Z" fill="#e11d48" />
        <path d="M 168 50 L 192 74 M 192 50 L 168 74" stroke="#ffffff" stroke-width="7" stroke-linecap="round" />
    </g>

    <g class="icono-error ico-validacion">
        <path d="M 180 24 L 222 92 H 138 Z" fill="#f59e0b" stroke="#d97706" stroke-width="4" stroke-linejoin="round" />
        <rect x="176" y="47" width="8" height="24" rx="4" fill="#ffffff" />
        <circle cx="180" cy="80" r="4.5" fill="#ffffff" />
    </g>

    <g class="icono-error ico-bd">
        <ellipse cx="180" cy="36" rx="30" ry="10" fill="#fb923c" stroke="#c2410c" stroke-width="3" />
        <path d="M 150 36 V 76 C 150 82 210 82 210 76 V 36" fill="#ea580c" stroke="#c2410c" stroke-width="3" />
        <path d="M 150 56 C 150 62 210 62 210 56" fill="none" stroke="#fed7aa" stroke-width="2.5" />
        <circle cx="206" cy="76" r="14" fill="#dc2626" stroke="#ffffff" stroke-width="3" />
        <path d="M 200 70 L 212 82 M 212 70 L 200 82" stroke="#ffffff" stroke-width="3.5" stroke-linecap="round" />
    </g>

    <g class="icono-error ico-servidor">
        <circle class="humo" cx="145" cy="48" r="10" fill="#94a3b8" opacity="0.6" />
        <circle class="humo" cx="215" cy="44" r="8" fill="#94a3b8" opacity="0.5" />
        <circle cx="180" cy="58" r="32" fill="#dc2626" />
        <path d="M 184 34 L 164 62 H 179 L 174 83 L 196 54 H 181 Z" fill="#fef08a" />
    </g>

    <g class="robot-cuerpo-total">
        <g class="brazo-izq">
            <path d="M 112 284 C 96 304 88 352 94 396 C 106 372 115 332 116 293 Z" fill="#ffffff" stroke="#b8cae6" stroke-width="3" stroke-linejoin="round" />
            <path d="M 102 316 Q 95 350 97 380" fill="none" stroke="#4682eb" stroke-width="4" stroke-linecap="round" />
        </g>

        <g class="brazo-der">
            <path d="M 248 284 C 264 304 272 352 266 396 C 254 372 245 332 244 293 Z" fill="#ffffff" stroke="#b8cae6" stroke-width="3" stroke-linejoin="round" />
            <path d="M 258 316 Q 265 350 263 380" fill="none" stroke="#4682eb" stroke-width="4" stroke-linecap="round" />
        </g>

        <g class="robot-cuerpo">
            <path d="M 126 276 Q 180 272 234 276 C 238 330 228 422 180 422 C 132 422 122 330 126 276 Z" fill="#ffffff" stroke="#b8cae6" stroke-width="3" />
            <path d="M 225 280 C 230 340 218 410 175 414 C 215 426 244 365 242 278 Z" fill="#dbe6f7" opacity="0.7" clip-path="url(#{$clipCuerpo})" />
            <path d="M 164 323 H 196 A 6 6 0 0 1 202 329 V 332 A 4 4 0 0 0 202 340 V 343 A 6 6 0 0 1 196 349 H 164 A 6 6 0 0 1 158 343 V 340 A 4 4 0 0 0 158 332 V 329 A 6 6 0 0 1 164 323 Z" fill="#0d1015" />
            <rect class="pecho-barra" x="168" y="330" width="24" height="4.5" rx="2.25" />
            <rect class="pecho-barra" x="168" y="338" width="16" height="4.5" rx="2.25" opacity="0.75" />
        </g>

        <g class="robot-cabeza">
            <rect x="118" y="136" width="124" height="118" rx="38" fill="#ffffff" stroke="#b8cae6" stroke-width="3" />
            <path d="M 232 145 C 238 205 224 244 150 248 L 245 258 L 245 140 Z" fill="#dbe6f7" opacity="0.65" clip-path="url(#{$clipCabeza})" />
            <rect x="136" y="166" width="88" height="58" rx="26" fill="#0d1015" />

            <g class="expresion exp-triste">
                <ellipse cx="162" cy="193" rx="8.5" ry="10.5" fill="#a5b4fc" />
                <ellipse cx="160" cy="189" rx="2.8" ry="3.5" fill="#ffffff" />
                <ellipse cx="198" cy="193" rx="8.5" ry="10.5" fill="#a5b4fc" />
                <ellipse cx="196" cy="189" rx="2.8" ry="3.5" fill="#ffffff" />
                <path d="M 152 179 L 170 175" stroke="#818cf8" stroke-width="3.2" stroke-linecap="round" />
                <path d="M 208 179 L 190 175" stroke="#818cf8" stroke-width="3.2" stroke-linecap="round" />
                <path d="M 171 212 Q 180 205 189 212" fill="none" stroke="#818cf8" stroke-width="3.4" stroke-linecap="round" />
            </g>

            <g class="expresion exp-alerta">
                <path d="M 152 183 L 171 190 L 152 197 Z" fill="#f87171" />
                <path d="M 208 183 L 189 190 L 208 197 Z" fill="#f87171" />
                <path d="M 171 210 H 189" stroke="#fca5a5" stroke-width="3.6" stroke-linecap="round" />
            </g>

            <g class="expresion exp-sorpresa">
                <circle cx="161" cy="191" r="10" fill="#fcd34d" />
                <circle cx="158" cy="187" r="3" fill="#ffffff" />
                <circle cx="199" cy="191" r="10" fill="#fcd34d" />
                <circle cx="196" cy="187" r="3" fill="#ffffff" />
                <ellipse cx="180" cy="210" rx="5.5" ry="4.5" fill="none" stroke="#fbbf24" stroke-width="3.2" />
            </g>

            <g class="expresion exp-desconectado">
                <rect x="151" y="189" width="21" height="5" rx="2.5" fill="#fb923c" />
                <rect x="188" y="189" width="21" height="5" rx="2.5" fill="#fb923c" />
                <path d="M 169 210 Q 174 205 180 210 T 191 210" fill="none" stroke="#fdba74" stroke-width="3.2" stroke-linecap="round" />
            </g>

            <g class="expresion exp-mareado">
                <path d="M 154 183 L 170 199 M 170 183 L 154 199" stroke="#f87171" stroke-width="5" stroke-linecap="round" />
                <path d="M 190 183 L 206 199 M 206 183 L 190 199" stroke="#f87171" stroke-width="5" stroke-linecap="round" />
                <path d="M 169 211 Q 174 206 180 211 T 191 211" fill="none" stroke="#fca5a5" stroke-width="3.2" stroke-linecap="round" />
            </g>

            <path d="M 104 186 C 102 102 258 102 256 186" fill="none" stroke="#4682eb" stroke-width="8" stroke-linecap="round" />
            <rect x="92" y="170" width="20" height="52" rx="10" fill="#4682eb" transform="rotate(-4 102 196)" />
            <rect x="248" y="170" width="20" height="52" rx="10" fill="#4682eb" transform="rotate(4 258 196)" />
            <path d="M 102 218 C 106 254 134 260 156 256" fill="none" stroke="#4682eb" stroke-width="5.5" stroke-linecap="round" />
            <rect x="148" y="249" width="24" height="12" rx="6" fill="#4682eb" transform="rotate(-4 160 255)" />
        </g>
    </g>
</svg>
SVG;
}

/**
 * Renderiza el componente de error animado con TOTO en variante 'hero', 'modal' o 'inline'.
 */
function render_toto_error(
    string $tipo,
    string $titulo,
    string $mensaje,
    ?string $codigoBadge = null,
    string $variante = 'modal',
    string $accionesHtml = '',
    int $bloqueoSegundos = 0
): string {
    $tipoSeguro = normalizar_tipo_toto($tipo);
    $varianteSegura = in_array($variante, ['hero', 'modal', 'inline'], true) ? $variante : 'modal';

    $badgesDefecto = [
        'http'       => 'Error HTTP 404',
        '403'        => 'Error HTTP 403',
        'auth'       => 'Autenticación',
        'validacion' => 'Validación',
        'bd'         => 'Error 503 · Base de Datos',
        'servidor'   => 'Error HTTP 500',
    ];

    $badgeTexto = ($codigoBadge !== null && trim($codigoBadge) !== '')
        ? trim($codigoBadge)
        : ($badgesDefecto[$tipoSeguro] ?? 'Aviso');

    $codigoHttpSvg = '404';
    if ($tipoSeguro === 'http' && preg_match('/\b(\d{3})\b/', $badgeTexto, $m)) {
        $codigoHttpSvg = $m[1];
    }

    $svg        = render_toto_svg($tipoSeguro, $codigoHttpSvg);
    $badgeEsc   = htmlspecialchars($badgeTexto, ENT_QUOTES, 'UTF-8');
    $tituloEsc  = htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');
    $mensajeEsc = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');

    if ($varianteSegura === 'hero') {
        $bloqueAcciones = $accionesHtml !== '' ? '<div class="toto-error-acciones">' . $accionesHtml . '</div>' : '';
        return <<<HTML
<section class="toto-error-scope toto-error-hero tipo-{$tipoSeguro}" role="alert" aria-live="assertive">
    <div class="toto-error-escena">{$svg}</div>
    <span class="toto-error-badge">{$badgeEsc}</span>
    <h1 class="toto-error-titulo">{$tituloEsc}</h1>
    <p class="toto-error-mensaje">{$mensajeEsc}</p>
    {$bloqueAcciones}
</section>
HTML;
    }

    if ($varianteSegura === 'inline') {
        return <<<HTML
<div class="toto-error-scope toto-error-inline tipo-{$tipoSeguro}" role="alert" aria-live="polite">
    <div class="toto-error-escena">{$svg}</div>
    <span class="toto-error-badge">{$badgeEsc}</span>
    <h3 class="toto-error-titulo">{$tituloEsc}</h3>
    <p class="toto-error-mensaje">{$mensajeEsc}</p>
</div>
HTML;
    }

    // Variante 'modal' (flotante con overlay y glassmorphism)
    $bloqueCuentaRegresiva = '';
    $attrBloqueo           = '';
    if ($bloqueoSegundos > 0) {
        $segs = (int)$bloqueoSegundos;
        $tiempoFmt = sprintf('%02d:%02d', intdiv($segs, 60), $segs % 60);
        $attrBloqueo = ' data-toto-bloqueo-segundos="' . $segs . '"';
        $bloqueCuentaRegresiva = '<div class="toto-bloqueo-pill" data-toto-countdown="' . $segs . '" role="timer" aria-live="polite">'
            . '<span data-toto-countdown-prefix>Vuelve a intentar en </span>'
            . '<strong data-toto-countdown-time>' . htmlspecialchars($tiempoFmt, ENT_QUOTES, 'UTF-8') . '</strong>'
            . '</div>';
    }

    return <<<HTML
<div class="toto-modal-overlay" data-toto-modal{$attrBloqueo} role="dialog" aria-modal="true" aria-labelledby="toto-modal-titulo">
    <div class="toto-error-scope toto-error-modal tipo-{$tipoSeguro}">
        <button type="button" class="toto-modal-cerrar-x" data-toto-close aria-label="Cerrar aviso">&times;</button>
        <div class="toto-error-escena">{$svg}</div>
        <span class="toto-error-badge">{$badgeEsc}</span>
        <h2 id="toto-modal-titulo" class="toto-error-titulo">{$tituloEsc}</h2>
        <p class="toto-error-mensaje">{$mensajeEsc}</p>
        {$bloqueCuentaRegresiva}
        <button type="button" class="toto-modal-btn-primario" data-toto-close>Entendido / Intentar de nuevo</button>
    </div>
</div>
HTML;
}
