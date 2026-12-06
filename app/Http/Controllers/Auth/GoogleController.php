<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Persona;
use App\Models\Rol;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * C17 · Iniciar sesión o registrarse con Google.
 *
 * Qué se guarda: nombre, apellidos, correo y el identificador de la cuenta de Google (google_id).
 * Qué NO se guarda: la contraseña de Google (nunca llega aquí), la foto ni el token de acceso.
 *
 * Casos:
 *  1. Ya entró antes con Google (mismo google_id)        → inicia sesión.
 *  2. Ya tenía cuenta con ese correo (registro normal)    → se vinculan las dos formas y entra.
 *  3. Es nuevo                                            → pantalla "Completa tu registro"
 *     (confirma apellidos, teléfono opcional y acepta el aviso de privacidad).
 */
class GoogleController extends Controller
{
    /** Clave de sesión donde se guardan los datos de Google mientras la persona completa su registro. */
    private const PENDIENTE = 'google_pendiente';

    /** Manda a la persona a la pantalla de Google para elegir su cuenta. */
    public function redirigir(): RedirectResponse
    {
        if (! self::configurado()) {
            return redirect()->route('login')
                ->withErrors(['email' => 'El inicio de sesión con Google todavía no está configurado. Usa tu correo y contraseña.']);
        }

        // Solo se pide permiso para nombre y correo (openid, profile, email).
        return Socialite::driver('google')
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    /** Google regresa aquí después de que la persona elige su cuenta. */
    public function callback(Request $request): RedirectResponse
    {
        // La persona dio "Cancelar" en la pantalla de Google.
        if ($request->has('error')) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Cancelaste el inicio de sesión con Google.']);
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')
                ->withErrors(['email' => 'No pudimos iniciar sesión con Google. Intenta de nuevo.']);
        }

        $datos = $google->getRaw();
        $correo = Str::lower((string) $google->getEmail());

        // Solo se aceptan correos que Google ya comprobó.
        if ($correo === '' || ! filter_var($datos['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Tu cuenta de Google no tiene un correo verificado. Usa tu correo y contraseña.']);
        }

        $googleId = (string) $google->getId();

        // Caso 1: ya entró antes con Google.
        $persona = Persona::withTrashed()->where('google_id', $googleId)->first();

        if ($persona?->trashed()) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Esta cuenta fue dada de baja. Si crees que es un error, contáctanos.']);
        }

        // Caso 2: ya tenía cuenta con ese correo → se vincula.
        if (! $persona) {
            $persona = Persona::where('email', $correo)->first();

            if ($persona) {
                $cambios = ['google_id' => $googleId];

                if (! $persona->hasVerifiedEmail()) {
                    // Google ya comprobó que el correo es de esta persona.
                    $cambios['email_verified_at'] = now();
                    // Si la cuenta nunca se verificó, la contraseña pudo haberla puesto otra persona
                    // que usó este correo sin ser su dueña. Se cambia por una aleatoria; la dueña puede
                    // entrar con Google o crear una nueva con "¿Olvidaste tu contraseña?".
                    $cambios['contrasena'] = Str::password(32);
                }

                $persona->forceFill($cambios)->save();
            }
        }

        if ($persona) {
            return $this->iniciarSesion($request, $persona);
        }

        // Caso 3: es nuevo. Se guardan sus datos solo en la sesión hasta que acepte el aviso.
        [$ap, $am] = self::separarApellidos((string) ($datos['family_name'] ?? ''));

        $request->session()->put(self::PENDIENTE, [
            'google_id' => $googleId,
            'email' => $correo,
            'nombre' => Str::limit((string) ($datos['given_name'] ?? $google->getName() ?? ''), 60, ''),
            'ap' => $ap,
            'am' => $am,
        ]);

        return redirect()->route('google.completar');
    }

    /** Pantalla "Completa tu registro" (solo la primera vez). */
    public function completar(Request $request): View|RedirectResponse
    {
        $pendiente = $request->session()->get(self::PENDIENTE);

        if (! $pendiente) {
            return redirect()->route('registro');
        }

        return view('Register.completar-google', ['google' => $pendiente]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        $pendiente = $request->session()->get(self::PENDIENTE);

        if (! $pendiente) {
            return redirect()->route('registro')
                ->withErrors(['email' => 'Tu sesión con Google expiró. Vuelve a dar clic en "Registrarme con Google".']);
        }

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60'],
            'ap' => ['required', 'string', 'max:60'],
            'am' => ['nullable', 'string', 'max:60'],
            'telefono' => ['nullable', 'digits:10'],
            'aviso' => ['accepted'],
        ], [
            'aviso.accepted' => 'Debes aceptar el aviso de privacidad.',
        ]);

        // Por si en otra pestaña ya se creó la cuenta con este correo o esta cuenta de Google.
        $existente = Persona::where('google_id', $pendiente['google_id'])
            ->orWhere('email', $pendiente['email'])
            ->first();

        if ($existente) {
            $request->session()->forget(self::PENDIENTE);

            return redirect()->route('login')
                ->withErrors(['email' => 'Ya existe una cuenta con este correo. Inicia sesión con Google.']);
        }

        $rolCliente = Rol::firstOrCreate(['nombre' => Rol::CLIENTE]);

        $persona = new Persona([
            ...collect($datos)->except(['aviso'])->all(),
            'email' => $pendiente['email'],
            // La columna es obligatoria: se pone una contraseña aleatoria que nadie conoce.
            // Si después quiere entrar con contraseña, usa "¿Olvidaste tu contraseña?".
            'contrasena' => Str::password(32),
            'id_rol' => $rolCliente->id_rol,
            'aviso_aceptado_at' => now(),
            'aviso_version' => config('milcumbres.aviso_privacidad.version'),
        ]);

        // Google ya comprobó el correo, así que no hace falta el correo de verificación.
        $persona->forceFill([
            'google_id' => $pendiente['google_id'],
            'email_verified_at' => now(),
        ])->save();

        $request->session()->forget(self::PENDIENTE);

        return $this->iniciarSesion($request, $persona, '¡Bienvenido a Mil Cumbres! Tu cuenta quedó lista.');
    }

    /** ¿Están puestas las llaves de Google en el .env? */
    public static function configurado(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    private function iniciarSesion(Request $request, Persona $persona, ?string $mensaje = null): RedirectResponse
    {
        Auth::login($persona);
        $request->session()->regenerate();
        $request->session()->forget('correo_por_verificar');

        $destino = $persona->esAdmin() ? route('admin.resumen') : route('inicio');
        $respuesta = redirect()->intended($destino);

        return $mensaje ? $respuesta->with('ok', $mensaje) : $respuesta;
    }

    /**
     * Google manda los apellidos juntos ("García López").
     * Se toma la primera palabra como apellido paterno y el resto como materno;
     * la persona los puede corregir en "Completa tu registro".
     */
    private static function separarApellidos(string $apellidos): array
    {
        $partes = preg_split('/\s+/', trim($apellidos), 2);

        return [
            Str::limit($partes[0] ?? '', 60, ''),
            Str::limit($partes[1] ?? '', 60, ''),
        ];
    }
}
