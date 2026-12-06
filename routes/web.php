<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RecuperarContrasenaController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\Auth\VerificarCorreoController;
use App\Http\Controllers\CalificacionController;
use App\Http\Controllers\ConsultoriaController;
use App\Http\Controllers\ExperienciaController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\SolicitudController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sitio público (C01 – C13)
|--------------------------------------------------------------------------
*/
Route::get('/', [InicioController::class, 'index'])->name('inicio');                                   // C01
Route::get('/nuestro-modelo', [InicioController::class, 'modelo'])->name('modelo');                     // C13
Route::view('/aviso-de-privacidad', 'privacidad')->name('privacidad');

Route::get('/experiencias', [ExperienciaController::class, 'index'])->name('experiencias.index');       // C02
Route::get('/experiencias/{experiencia}/{slug?}', [ExperienciaController::class, 'show'])
    ->whereNumber('experiencia')->name('experiencias.show');                                            // C03

Route::get('/consultoria', [ConsultoriaController::class, 'index'])->name('consultoria.index');         // C10

Route::middleware('guest')->group(function () {
    Route::get('/ingresar', [LoginController::class, 'create'])->name('login');                        // C04
    Route::post('/ingresar', [LoginController::class, 'store'])->name('login.store');
    Route::get('/registro', [RegistroController::class, 'create'])->name('registro');                  // C05
    Route::post('/registro', [RegistroController::class, 'store'])->name('registro.store');

    Route::get('/olvide-contrasena', [RecuperarContrasenaController::class, 'create'])->name('password.request'); // C14
    Route::post('/olvide-contrasena', [RecuperarContrasenaController::class, 'store'])->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [RecuperarContrasenaController::class, 'edit'])->name('password.reset');
    Route::post('/restablecer-contrasena', [RecuperarContrasenaController::class, 'update'])->name('password.update');

    // C17 · Iniciar sesión o registrarse con Google
    Route::get('/auth/google', [GoogleController::class, 'redirigir'])->name('google.redirigir');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
    Route::get('/registro/google', [GoogleController::class, 'completar'])->name('google.completar');
    Route::post('/registro/google', [GoogleController::class, 'guardar'])
        ->middleware('throttle:10,1')->name('google.guardar');
});

// C15 · Verificación de correo: funciona sin sesión, porque sin verificar no se puede iniciar sesión.
Route::get('/verificar-correo', [VerificarCorreoController::class, 'aviso'])->name('verification.notice');
Route::get('/verificar-correo/{id}/{hash}', [VerificarCorreoController::class, 'verificar'])
    ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/verificar-correo/reenviar', [VerificarCorreoController::class, 'reenviar'])
    ->middleware('throttle:3,1')->name('verification.send');

Route::middleware('auth')->group(function () {
    Route::post('/salir', [LoginController::class, 'destroy'])->name('logout');
});

// Solo cuentas con el correo verificado pueden solicitar, pagar y pedir consultorías.
Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/solicitar', [SolicitudController::class, 'create'])->name('solicitudes.create');       // C06
    Route::post('/solicitar', [SolicitudController::class, 'store'])->name('solicitudes.store');
    Route::get('/solicitudes/{solicitud}/acuse', [SolicitudController::class, 'acuse'])->name('solicitudes.acuse'); // C07
    Route::get('/mis-solicitudes', [SolicitudController::class, 'index'])->name('solicitudes.index');   // C08
    Route::patch('/solicitudes/{solicitud}/cancelar', [SolicitudController::class, 'cancelar'])->name('solicitudes.cancelar');

    Route::get('/solicitudes/{solicitud}/pago', [PagoController::class, 'create'])->name('pagos.create'); // C09
    Route::post('/solicitudes/{solicitud}/pago', [PagoController::class, 'store'])->name('pagos.store');
    
    Route::get('/consultoria/solicitar', [ConsultoriaController::class, 'create'])->name('consultoria.create'); // C11
    Route::post('/consultoria/solicitar', [ConsultoriaController::class, 'store'])->name('consultoria.store');
    Route::get('/consultoria/{consultoria}/acuse', [ConsultoriaController::class, 'acuse'])->name('consultoria.acuse'); // C12

    // Enlace público para reseñar (código QR). Pide sesión porque solo reseñan quienes reservaron.
    Route::redirect('/resenas', '/resenas/nueva')->name('resenas.index');
    Route::get('/resenas/nueva', [CalificacionController::class, 'nueva'])->name('resenas.nueva');
    Route::post('/resenas', [CalificacionController::class, 'guardarGeneral'])
        ->middleware('throttle:5,1')->name('resenas.store');

    Route::get('/calificar/{asignacion}', [CalificacionController::class, 'create'])
        ->whereNumber('asignacion')->name('calificaciones.create');                                     // C16
    Route::post('/calificar/{asignacion}', [CalificacionController::class, 'store'])
        ->whereNumber('asignacion')->name('calificaciones.store');
});

/*
|--------------------------------------------------------------------------
| Panel admin (A01 – A09)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/resumen');

    Route::get('/solicitudes', [Admin\SolicitudController::class, 'index'])->name('solicitudes.index');           // A01
    Route::get('/solicitudes/{solicitud}', [Admin\SolicitudController::class, 'show'])->name('solicitudes.show');  // A02
    Route::patch('/solicitudes/{solicitud}/estado', [Admin\SolicitudController::class, 'estado'])->name('solicitudes.estado');
    Route::delete('/solicitudes/{solicitud}', [Admin\SolicitudController::class, 'destroy'])
    ->name('solicitudes.destroy');
    
    Route::get('/pagos', [Admin\PagoController::class, 'index'])->name('pagos.index');                            // A03
    Route::patch('/pagos/{pago}', [Admin\PagoController::class, 'update'])->name('pagos.update');

    Route::get('/consultorias', [Admin\ConsultoriaController::class, 'index'])->name('consultorias.index');       // A04
    Route::get('/consultorias/{consultoria}', [Admin\ConsultoriaController::class, 'show'])->name('consultorias.show');
    Route::patch('/consultorias/{consultoria}/estado', [Admin\ConsultoriaController::class, 'estado'])->name('consultorias.estado');
    Route::post('/consultorias/{consultoria}/seguimiento', [Admin\ConsultoriaController::class, 'seguimiento'])->name('consultorias.seguimiento');

    Route::get('/calendario', [Admin\CalendarioController::class, 'index'])->name('calendario');                  // A05

    // Galería: solo sube/quita imágenes y regresa a la misma edición (no guarda el resto del formulario).
    Route::post('/experiencias/{experiencia}/galeria', [Admin\ExperienciaController::class, 'subirGaleria'])
        ->name('experiencias.galeria');

    // Portada: sube solo la foto de portada (o la URL) y regresa a esta misma edición.
    Route::post('/experiencias/{experiencia}/portada', [Admin\ExperienciaController::class, 'subirPortada'])
        ->name('experiencias.portada');

    Route::resource('experiencias', Admin\ExperienciaController::class)->except('show');                          // A06 / A07

    Route::resource('ofertas', Admin\OfertaController::class)->except('show')
        ->parameters(['ofertas' => 'oferta']);                                                                    // Ofertas por tiempo limitado

    Route::resource('zonas', Admin\ZonaController::class)->except('show');                                        // Zonas (catálogo)

    Route::get('/reservas/nueva', [Admin\ReservaController::class, 'create'])->name('reservas.create');           // Reservar a nombre de un cliente
    Route::post('/reservas', [Admin\ReservaController::class, 'store'])->name('reservas.store');

    Route::get('/resumen', [Admin\ResumenController::class, 'index'])->name('resumen');                           // A08

    Route::get('/usuarios', [Admin\UsuarioController::class, 'index'])->name('usuarios.index');                   // A09
    Route::patch('/usuarios/{persona}', [Admin\UsuarioController::class, 'update'])->name('usuarios.update');
    Route::delete('/usuarios/{persona}', [Admin\UsuarioController::class, 'destroy'])->name('usuarios.destroy');

    Route::get('/apariencia', [Admin\AparienciaController::class, 'edit'])->name('apariencia.edit');          // A12
    Route::put('/apariencia', [Admin\AparienciaController::class, 'update'])->name('apariencia.update');

    Route::get('/servicios-inicio', [Admin\ServicioInicioController::class, 'index'])->name('servicios.index');   // Imagen de las tarjetas de Servicios
    Route::put('/servicios-inicio/{servicio}', [Admin\ServicioInicioController::class, 'update'])->name('servicios.update');
    Route::put('/servicios-inicio/{servicio}/textos', [Admin\ServicioInicioController::class, 'textos'])->name('servicios.textos');
    Route::put('/quienes-somos/{clave}', [Admin\ServicioInicioController::class, 'quienesSomos'])
        ->whereIn('clave', ['mision', 'valores'])->name('quienes.update');

    // Contenido de inicio: galería, guías, equipo, clientes y aliados
    Route::get('/contenido-inicio', [Admin\ContenidoInicioController::class, 'index'])->name('contenido.index');
    Route::post('/contenido-inicio/{seccion}', [Admin\ContenidoInicioController::class, 'store'])
        ->whereIn('seccion', ['galeria', 'guias', 'equipo', 'clientes', 'aliados'])->name('contenido.store');
    Route::put('/contenido-inicio/elemento/{contenido}', [Admin\ContenidoInicioController::class, 'update'])->name('contenido.update');
    Route::delete('/contenido-inicio/elemento/{contenido}', [Admin\ContenidoInicioController::class, 'destroy'])->name('contenido.destroy');

    // Temporadas: textos del riel naranja debajo de la barra superior (solo texto).
    Route::get('/temporadas', [Admin\TemporadaController::class, 'index'])->name('temporadas.index');
    Route::post('/temporadas', [Admin\TemporadaController::class, 'store'])->name('temporadas.store');
    Route::put('/temporadas/{temporada}', [Admin\TemporadaController::class, 'update'])->name('temporadas.update');
    Route::patch('/temporadas/{temporada}/activa', [Admin\TemporadaController::class, 'activa'])->name('temporadas.activa');
    Route::delete('/temporadas/{temporada}', [Admin\TemporadaController::class, 'destroy'])->name('temporadas.destroy');

    Route::get('/opiniones', [Admin\CalificacionController::class, 'index'])->name('calificaciones.index');       // A11
    Route::get('/opiniones/qr', [Admin\CalificacionController::class, 'qr'])->name('calificaciones.qr');         // QR del enlace de reseñas
    Route::patch('/opiniones/{calificacion}/estado', [Admin\CalificacionController::class, 'estado'])->name('calificaciones.estado');
    Route::patch('/opiniones/{calificacion}/respuesta', [Admin\CalificacionController::class, 'respuesta'])->name('calificaciones.respuesta');
    Route::delete('/opiniones/{calificacion}', [Admin\CalificacionController::class, 'destroy'])->name('calificaciones.destroy');
});
