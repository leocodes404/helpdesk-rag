<?php

namespace App\Support;

class UiHelper
{
    /**
     * Genera URL portable con cache-busting basado en filemtime() sin lanzar warnings.
     */
    public static function asset(string $ruta): string
    {
        $limpia = ltrim($ruta, '/');
        $rutaCompleta = public_path($limpia);
        $url = asset($limpia);

        if (is_file($rutaCompleta)) {
            $mtime = @filemtime($rutaCompleta);
            if ($mtime !== false) {
                return $url . '?v=' . $mtime;
            }
        }

        return $url;
    }

    public static function claseEstado(string $estado): string
    {
        $norm = mb_strtolower(trim($estado));
        if (in_array($norm, ['registrado', 'abierto', 'pendiente'], true)) {
            return 'badge-estado--abierto';
        }
        if (in_array($norm, ['en atencion', 'en atención', 'en proceso'], true)) {
            return 'badge-estado--proceso';
        }

        return 'badge-estado--resuelto';
    }

    public static function clasePrioridad(string $prioridad): string
    {
        $norm = mb_strtolower(trim($prioridad));
        if (str_contains($norm, 'crít') || str_contains($norm, 'crit') || str_contains($norm, 'alta')) {
            return 'badge-prio--alta';
        }
        if (str_contains($norm, 'media')) {
            return 'badge-prio--media';
        }

        return 'badge-prio--baja';
    }

    public static function iniciales(string $nombre): string
    {
        $partes = preg_split('/\s+/', trim($nombre)) ?: ['U'];
        $ini = '';
        foreach (array_slice($partes, 0, 2) as $parte) {
            if ($parte !== '') {
                $ini .= mb_strtoupper(mb_substr($parte, 0, 1));
            }
        }

        return $ini !== '' ? $ini : 'US';
    }

    /**
     * Catálogo centralizado de mensajes amigables TOTO por código HTTP.
     *
     * @return array{tipo:string,badge:string,titulo:string,mensaje:string}
     */
    public static function catalogoErrorHttp(int $status): array
    {
        return match ($status) {
            400 => [
                'tipo' => 'validacion',
                'badge' => 'Error HTTP 400 · Validación',
                'titulo' => 'Solicitud no válida',
                'mensaje' => 'Los datos enviados no son válidos. Revisa la información e intenta nuevamente.',
            ],
            401 => [
                'tipo' => 'auth',
                'badge' => 'Error HTTP 401 · Autenticación',
                'titulo' => 'Sesión expirada o no autenticada',
                'mensaje' => 'Tu sesión expiró o debes iniciar sesión para continuar.',
            ],
            403 => [
                'tipo' => '403',
                'badge' => 'Error HTTP 403 · Permisos',
                'titulo' => 'Acceso restringido: no tienes permisos para este recurso',
                'mensaje' => 'Tu cuenta no cuenta con los permisos necesarios para acceder a este recurso.',
            ],
            404 => [
                'tipo' => 'http',
                'badge' => 'Error HTTP 404',
                'titulo' => 'No encontramos la página o recurso solicitado',
                'mensaje' => 'La página o el recurso que buscas no existe o ya no se encuentra disponible.',
            ],
            405 => [
                'tipo' => 'http',
                'badge' => 'Error HTTP 405',
                'titulo' => 'Método HTTP no permitido',
                'mensaje' => 'Esta acción solo puede ejecutarse mediante el método seguro correspondiente.',
            ],
            419 => [
                'tipo' => 'validacion',
                'badge' => 'Error HTTP 419 · Sesión',
                'titulo' => 'Sesión de formulario expirada',
                'mensaje' => 'Por seguridad, tu sesión de formulario expiró. Recarga la página e intenta nuevamente.',
            ],
            429 => [
                'tipo' => 'auth',
                'badge' => 'Error HTTP 429 · Límite',
                'titulo' => 'Demasiados intentos en poco tiempo',
                'mensaje' => 'Por seguridad, espera unos segundos antes de volver a intentarlo.',
            ],
            503 => [
                'tipo' => 'bd',
                'badge' => 'Error 503 · Base de Datos',
                'titulo' => 'Sin conexión con la base de datos MySQL',
                'mensaje' => 'No se pudo conectar con la base de datos en este momento. Intenta nuevamente en unos minutos.',
            ],
            default => [
                'tipo' => 'servidor',
                'badge' => 'Error HTTP 500',
                'titulo' => 'Ocurrió un error interno en el servidor',
                'mensaje' => 'Ocurrió un inconveniente al procesar tu solicitud. Intenta nuevamente en unos minutos.',
            ],
        };
    }
}
