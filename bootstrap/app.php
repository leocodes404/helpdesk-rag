<?php

use App\Http\Middleware\VerificarRol;
use App\Support\UiHelper;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'rol' => VerificarRol::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $renderToto = static function (Request $request, int $status, ?string $mensajeCustom = null) {
            $meta = UiHelper::catalogoErrorHttp($status);
            $mensaje = ($mensajeCustom !== null && trim($mensajeCustom) !== '')
                ? trim($mensajeCustom)
                : $meta['mensaje'];

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'ok' => false,
                    'exito' => false,
                    'codigo' => $status,
                    'error_tipo' => $meta['tipo'],
                    'titulo' => $meta['titulo'],
                    'mensaje' => $mensaje,
                ], $status);
            }

            return response()->view('errors.toto', [
                'codigoHttp' => $status,
                'tipoToto' => $meta['tipo'],
                'etiquetaError' => $meta['badge'],
                'tituloError' => $meta['titulo'],
                'mensajeError' => $mensaje,
            ], $status);
        };

        $esErrorConexionBd = static function (Throwable $e): bool {
            $sqlState = (string) $e->getCode();
            $msg = strtolower($e->getMessage());
            $codigosConexion = ['2002', '2006', '1045', '1049', '08001', '08004', '08006', '08s01'];

            if (in_array(strtolower($sqlState), $codigosConexion, true)) {
                return true;
            }

            foreach (['connection refused', 'server has gone away', 'unknown database', 'access denied for user', 'no se puede establecer una conexión'] as $patron) {
                if (str_contains($msg, $patron)) {
                    return true;
                }
            }

            return false;
        };

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($renderToto) {
            return $renderToto($request, 419);
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($renderToto) {
            return $renderToto($request, 429);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($renderToto) {
            $status = $e->getStatusCode();
            $soportados = [400, 401, 403, 404, 405, 419, 429, 500, 503];
            $codigo = in_array($status, $soportados, true) ? $status : 500;

            return $renderToto($request, $codigo);
        });

        $exceptions->render(function (PDOException|QueryException $e, Request $request) use ($renderToto, $esErrorConexionBd) {
            if ($esErrorConexionBd($e)) {
                return $renderToto($request, 503);
            }

            if (! config('app.debug')) {
                return $renderToto($request, 500);
            }

            return null;
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($renderToto) {
            if ($e instanceof ValidationException || $e instanceof AuthenticationException) {
                return null;
            }

            if (! config('app.debug')) {
                return $renderToto($request, 500);
            }

            return null;
        });
    })->create();
