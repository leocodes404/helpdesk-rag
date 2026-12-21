<?php

namespace App\Http\Controllers;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_INTENTOS = 5;
    private const DECAY_HISTORIAL_SEG = 1800; // 30 minutos

    public function showLogin(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('panel');
        }

        $authTab = (string) session('auth_tab', 'login');
        $authEmail = (string) session('auth_email', old('correo', ''));
        $bloqueoSegundos = max(0, (int) session('flash_bloqueo_segundos', 0));
        $bloqueoCorreo = trim((string) session('flash_bloqueo_correo', ''));

        if ($bloqueoCorreo !== '') {
            $authEmail = $bloqueoCorreo;
        }

        // Persistir cuenta regresiva si el usuario recarga (F5) durante el bloqueo
        $correoSeguimiento = $bloqueoCorreo !== ''
            ? $bloqueoCorreo
            : trim((string) $request->session()->get('login_correo_bloqueo', ''));

        if ($correoSeguimiento !== '') {
            $lockKey = $this->lockKey($request, $correoSeguimiento);
            if (RateLimiter::tooManyAttempts($lockKey, 1)) {
                $bloqueoSegundos = max(1, (int) RateLimiter::availableIn($lockKey));
                if ($authEmail === '') {
                    $authEmail = $correoSeguimiento;
                }
            } else {
                $bloqueoSegundos = 0;
                $request->session()->forget('login_correo_bloqueo');
            }
        }

        return view('auth.login', [
            'authTab' => $authTab,
            'authEmail' => $authEmail,
            'bloqueoSegundos' => $bloqueoSegundos,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $correo = strtolower(trim((string) $request->input('correo', $request->input('email', ''))));
        $clave = (string) $request->input('clave', $request->input('password', ''));

        if ($correo === '' || $clave === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return redirect()->route('login')->with([
                'auth_tab' => 'login',
                'auth_email' => $correo,
                'flash_error_tipo' => 'validacion',
                'flash_error_titulo' => 'Completa tus credenciales',
                'flash_error_badge' => 'Validación',
                'flash_error' => 'Ingresa un correo institucional válido y tu contraseña.',
            ]);
        }

        $lockKey = $this->lockKey($request, $correo);
        $attemptsKey = $this->attemptsKey($request, $correo);
        $levelKey = $this->levelKey($request, $correo);

        // 1. Verificar bloqueo activo antes de consultar la contraseña
        if (RateLimiter::tooManyAttempts($lockKey, 1)) {
            $segundos = max(1, (int) RateLimiter::availableIn($lockKey));
            $request->session()->put('login_correo_bloqueo', $correo);

            return redirect()->route('login')->with([
                'auth_tab' => 'login',
                'auth_email' => $correo,
                'flash_error_tipo' => 'auth',
                'flash_error_titulo' => 'Acceso bloqueado temporalmente',
                'flash_error_badge' => 'Error HTTP 429 · Seguridad',
                'flash_error' => 'Demasiados intentos fallidos. Por seguridad, espera antes de volver a intentar.',
                'flash_bloqueo_segundos' => $segundos,
                'flash_bloqueo_correo' => $correo,
            ]);
        }

        // 2. Verificar credenciales contra Usuarios (sin enumerar si el correo existe)
        $usuario = Usuario::where('email', $correo)->first();
        $credencialesValidas = $usuario !== null
            && $usuario->estaActivo()
            && Hash::check($clave, (string) $usuario->password_hash);

        if (! $credencialesValidas) {
            RateLimiter::hit($attemptsKey, self::DECAY_HISTORIAL_SEG);
            $intentos = (int) RateLimiter::attempts($attemptsKey);

            if ($intentos >= self::MAX_INTENTOS) {
                RateLimiter::clear($attemptsKey);
                RateLimiter::hit($levelKey, self::DECAY_HISTORIAL_SEG);
                $nivel = (int) RateLimiter::attempts($levelKey);

                $duracion = match (true) {
                    $nivel === 1 => 30,
                    $nivel === 2 => 120,
                    default => 300,
                };

                RateLimiter::hit($lockKey, $duracion);
                $request->session()->put('login_correo_bloqueo', $correo);

                return redirect()->route('login')->with([
                    'auth_tab' => 'login',
                    'auth_email' => $correo,
                    'flash_error_tipo' => 'auth',
                    'flash_error_titulo' => 'Acceso bloqueado temporalmente',
                    'flash_error_badge' => 'Error HTTP 429 · Seguridad',
                    'flash_error' => 'Demasiados intentos fallidos. Por seguridad, espera antes de volver a intentar.',
                    'flash_bloqueo_segundos' => $duracion,
                    'flash_bloqueo_correo' => $correo,
                ]);
            }

            $restantes = max(1, self::MAX_INTENTOS - $intentos);

            return redirect()->route('login')->with([
                'auth_tab' => 'login',
                'auth_email' => $correo,
                'flash_error_tipo' => 'auth',
                'flash_error_titulo' => 'Credenciales incorrectas',
                'flash_error_badge' => 'Autenticación',
                'flash_error' => "El correo o la contraseña no son válidos, o la cuenta está inactiva. Te quedan {$restantes} intento(s).",
            ]);
        }

        // 3. Acceso exitoso: limpiar historial de intentos y regenerar sesión
        RateLimiter::clear($attemptsKey);
        RateLimiter::clear($lockKey);
        RateLimiter::clear($levelKey);
        $request->session()->forget('login_correo_bloqueo');

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->intended(route('panel'));
    }

    public function register(Request $request): RedirectResponse
    {
        $passwordConfirm = $request->input('password_confirm', $request->input('password_confirmation'));

        $validator = Validator::make([
            'nombre' => trim((string) $request->input('nombre', '')),
            'apellido' => trim((string) $request->input('apellido', '')),
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'telefono' => trim((string) $request->input('telefono', '')),
            'password' => (string) $request->input('password', ''),
            'password_confirmation' => (string) $passwordConfirm,
        ], [
            'nombre' => ['required', 'string', 'min:2', 'max:100'],
            'apellido' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:Usuarios,email'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nombre.required' => 'Ingresa tus nombres.',
            'apellido.required' => 'Ingresa tus apellidos.',
            'email.required' => 'Ingresa tu correo institucional.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ya existe una cuenta registrada con ese correo institucional.',
            'password.required' => 'Ingresa una contraseña de al menos 8 caracteres.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'Las contraseñas ingresadas no coinciden.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('login')->withInput($request->except(['password', 'password_confirm', 'password_confirmation']))->with([
                'auth_tab' => 'registro',
                'flash_error_tipo' => 'validacion',
                'flash_error_titulo' => 'No se pudo crear la cuenta',
                'flash_error_badge' => 'Validación',
                'flash_error' => $validator->errors()->first(),
            ]);
        }

        $datos = $validator->validated();

        // Rol Solicitante forzado obligatoriamente en servidor (previene escalación de privilegios)
        $usuario = Usuario::create([
            'id_Rol' => Rol::SOLICITANTE,
            'nombre' => $datos['nombre'],
            'apellido' => $datos['apellido'],
            'email' => $datos['email'],
            'password_hash' => Hash::make($datos['password']),
            'telefono' => $datos['telefono'] !== '' ? $datos['telefono'] : null,
            'estado' => 'Activo',
        ]);

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route('panel')->with('panel_exito', 'Cuenta creada correctamente. Bienvenido a HelpDesk RAG.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('auth_exito', 'Has cerrado sesión correctamente.');
    }

    private function claveHash(Request $request, string $correo): string
    {
        return hash('sha256', (string) $request->ip() . '|' . strtolower(trim($correo)));
    }

    private function lockKey(Request $request, string $correo): string
    {
        return 'login:lock:' . $this->claveHash($request, $correo);
    }

    private function attemptsKey(Request $request, string $correo): string
    {
        return 'login:attempts:' . $this->claveHash($request, $correo);
    }

    private function levelKey(Request $request, string $correo): string
    {
        return 'login:level:' . $this->claveHash($request, $correo);
    }
}
