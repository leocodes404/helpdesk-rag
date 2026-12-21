<?php

namespace App\Http\Middleware;

use App\Models\Rol;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
    /**
     * Verifica que el usuario autenticado siga activo y pertenezca a uno de los roles permitidos.
     * Uso en rutas: ->middleware('rol:Administrador,Supervisor')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if (! $usuario) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'exito' => false,
                    'codigo' => 401,
                    'error_tipo' => 'auth',
                    'titulo' => 'Sesión no autenticada',
                    'mensaje' => 'Debes iniciar sesión para continuar.',
                ], 401);
            }

            return redirect()->route('login');
        }

        // Si el usuario fue desactivado mientras tenía sesión, cerrar sesión de inmediato
        if (! $usuario->estaActivo()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'exito' => false,
                    'codigo' => 403,
                    'error_tipo' => 'auth',
                    'titulo' => 'Sesión finalizada',
                    'mensaje' => 'No fue posible validar tu sesión. Inicia sesión nuevamente.',
                ], 403);
            }

            return redirect()->route('login')->with([
                'flash_error_tipo' => 'auth',
                'flash_error_titulo' => 'Sesión finalizada',
                'flash_error_badge' => 'Autenticación',
                'flash_error' => 'No fue posible validar tu sesión. Inicia sesión nuevamente.',
            ]);
        }

        if (empty($roles)) {
            return $next($request);
        }

        $rolUsuarioId = (int) $usuario->id_Rol;
        $rolUsuarioNorm = $this->normalizarRol($usuario->rol?->nombre ?? '');

        foreach ($roles as $permitido) {
            $permitidoNorm = $this->normalizarRol($permitido);

            if ($permitidoNorm === 'administrador' && $rolUsuarioId === Rol::ADMINISTRADOR) {
                return $next($request);
            }
            if ($permitidoNorm === 'supervisor' && $rolUsuarioId === Rol::SUPERVISOR) {
                return $next($request);
            }
            if ($permitidoNorm === 'tecnico' && $rolUsuarioId === Rol::TECNICO) {
                return $next($request);
            }
            if ($permitidoNorm === 'solicitante' && $rolUsuarioId === Rol::SOLICITANTE) {
                return $next($request);
            }
            if ($rolUsuarioNorm !== '' && $rolUsuarioNorm === $permitidoNorm) {
                return $next($request);
            }
        }

        abort(403, 'Tu cuenta no cuenta con los permisos necesarios para acceder a este recurso.');
    }

    private function normalizarRol(string $rol): string
    {
        $limpio = mb_strtolower(trim($rol));
        $limpio = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], $limpio);

        return match ($limpio) {
            'admin', 'administrador' => 'administrador',
            'supervisor', 'supervisor de soporte' => 'supervisor',
            'tecnico', 'tecnico ti' => 'tecnico',
            'solicitante' => 'solicitante',
            default => $limpio,
        };
    }
}
