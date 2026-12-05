<?php

namespace App\Http\Controllers;

use App\Models\AsignaExperiencia;
use App\Models\Experiencia;
use App\Models\AspectoCalificacion;
use App\Models\Calificacion;
use App\Models\CalificacionAspecto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** C16 · Calificar una experiencia vivida. */
class CalificacionController extends Controller
{
    /**
     * Enlace público para reseñar (el que va en el código QR).
     * Solo muestra las experiencias que la persona reservó; la regla de fondo
     * (fecha pasada, solicitud completada y plazo abierto) vive en AsignaExperiencia::puedeCalificarse().
     */
    public function resenas(Request $request): View
    {
        $usuario = $request->user();

        $calificadas = Calificacion::where('id_persona', $usuario->id_persona)
            ->get()
            ->keyBy('id_asigna_exp');

        $items = $usuario->solicitudes()
            ->with('experiencias')
            ->latest()
            ->get()
            ->flatMap(function ($solicitud) use ($calificadas) {
                return $solicitud->experiencias->map(function ($exp) use ($solicitud, $calificadas) {
                    $asignacion = $exp->pivot;
                    $asignacion->setRelation('solicitud', $solicitud);
                    $calificacion = $calificadas->get($asignacion->id_asigna_exp);

                    return [
                        'experiencia' => $exp,
                        'asignacion' => $asignacion,
                        'calificacion' => $calificacion,
                        'situacion' => $this->situacion($asignacion, $calificacion),
                    ];
                });
            })
            ->sortBy(fn ($item) => $item['asignacion']->fechaExperiencia()?->timestamp ?? 0)
            ->values();

        return view('Calificaciones.resenas', [
            'porCalificar' => $items->where('situacion', 'por_calificar')->values(),
            'hechas' => $items->where('situacion', 'hecha')->values(),
            'proximas' => $items->where('situacion', 'proxima')->values(),
            'enEspera' => $items->where('situacion', 'en_espera')->values(),
        ]);
    }

    /** En qué punto está una reservación para efectos de la reseña. */
    private function situacion(AsignaExperiencia $asignacion, ?Calificacion $calificacion): string
    {
        if ($calificacion) {
            return 'hecha';
        }

        if ($asignacion->solicitud?->estado === 'cancelada') {
            return 'cancelada';
        }

        if ($asignacion->puedeCalificarse()) {
            return 'por_calificar';
        }

        if ($asignacion->fechaExperiencia()?->isFuture()) {
            return 'proxima';
        }

        // Ya pasó la fecha pero Mil Cumbres aún no marca la reservación como completada.
        if ($asignacion->solicitud?->estado !== 'completada') {
            return 'en_espera';
        }

        return 'vencida';
    }

    /** Formulario para reseñar cualquier experiencia, con o sin reservación. */
    public function nueva(Request $request): View
    {
        return view('Calificaciones.resenas-nueva', [
            'experiencias' => Experiencia::orderBy('nombre')->get(['id_experiencia', 'nombre']),
            'etiquetas' => Calificacion::ETIQUETAS_ESTRELLAS,
            'preseleccion' => (int) $request->query('experiencia'),
        ]);
    }

    /** Guarda una reseña sin reservación. Una por persona y experiencia; se publica al momento. */
    public function guardarGeneral(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'id_experiencia' => ['required', 'integer', Rule::exists('experiencias', 'id_experiencia')->whereNull('deleted_at')],
            'estrellas' => ['required', 'integer', 'between:1,5'],
            'comentario' => ['nullable', 'string', 'max:1500'],
            'permite_publicar' => ['nullable', 'boolean'],
        ], [
            'id_experiencia.required' => 'Elige la experiencia que quieres reseñar.',
            'id_experiencia.exists' => 'Esa experiencia ya no está disponible.',
            'estrellas.required' => 'Elige de 1 a 5 estrellas.',
            'comentario.max' => 'El comentario puede tener hasta 1,500 caracteres.',
        ]);

        $usuario = $request->user();

        // Cuenta también las reseñas que ya dio por una reservación de esa experiencia.
        $yaReseno = Calificacion::where('id_persona', $usuario->id_persona)
            ->where('id_experiencia', $datos['id_experiencia'])
            ->exists();

        if ($yaReseno) {
            return back()->withInput()->withErrors([
                'id_experiencia' => 'Ya tienes una reseña de esta experiencia. Puedes editarla desde Mis solicitudes.',
            ]);
        }

        Calificacion::create([
            'id_asigna_exp' => null,
            'id_persona' => $usuario->id_persona,
            'id_experiencia' => $datos['id_experiencia'],
            'estrellas' => $datos['estrellas'],
            'comentario' => filled($datos['comentario'] ?? null) ? trim($datos['comentario']) : null,
            'permite_publicar' => $request->boolean('permite_publicar'),
            'estado' => 'publicada',
        ]);

        return redirect()->route('resenas.index')->with('ok', '¡Gracias! Publicamos tu reseña.');
    }

    /** Formulario (alta o edición dentro del plazo). */
    public function create(Request $request, AsignaExperiencia $asignacion): View|RedirectResponse
    {
        $this->autorizar($request, $asignacion);

        $calificacion = $asignacion->calificacion()->with('aspectos')->first();

        if ($redireccion = $this->validarDisponibilidad($asignacion, $calificacion)) {
            return $redireccion;
        }

        // Desde el correo se puede llegar con ?estrellas=N para dejarla preseleccionada.
        $preseleccion = (int) $request->query('estrellas');

        return view('Calificaciones.create', [
            'asignacion' => $asignacion,
            'experiencia' => $asignacion->experiencia,
            'solicitud' => $asignacion->solicitud,
            'calificacion' => $calificacion,
            'aspectos' => AspectoCalificacion::ordenados()->get(),
            'puntuaciones' => $calificacion?->aspectos->pluck('puntuacion', 'id_aspecto')->all() ?? [],
            'estrellasIniciales' => $calificacion?->estrellas ?? ($preseleccion >= 1 && $preseleccion <= 5 ? $preseleccion : null),
        ]);
    }

    /** Guarda la calificación nueva o los cambios. */
    public function store(Request $request, AsignaExperiencia $asignacion): RedirectResponse
    {
        $this->autorizar($request, $asignacion);

        $calificacion = $asignacion->calificacion()->first();

        if ($redireccion = $this->validarDisponibilidad($asignacion, $calificacion)) {
            return $redireccion;
        }

        $idsAspectos = AspectoCalificacion::pluck('id_aspecto')->all();

        $datos = $request->validate([
            'estrellas' => ['required', 'integer', 'between:1,5'],
            'recomendacion' => ['nullable', 'integer', 'between:0,10'],
            'aspectos' => ['nullable', 'array'],
            'aspectos.*' => ['nullable', 'integer', 'between:1,5'],
            'comentario' => ['nullable', 'string', 'max:1500'],
            'permite_publicar' => ['nullable', 'boolean'],
        ], [
            'estrellas.required' => 'Elige de 1 a 5 estrellas para calificar la experiencia.',
            'comentario.max' => 'El comentario puede tener hasta 1,500 caracteres.',
        ]);

        DB::transaction(function () use ($request, $asignacion, $calificacion, $datos, $idsAspectos) {
            $valores = [
                'estrellas' => $datos['estrellas'],
                'recomendacion' => $datos['recomendacion'] ?? null,
                'comentario' => filled($datos['comentario'] ?? null) ? trim($datos['comentario']) : null,
                'permite_publicar' => $request->boolean('permite_publicar'),
                // Se publica al momento. El admin solo filtra u oculta; en el sitio se ve si el cliente dio permiso.
                'estado' => 'publicada',
            ];

            if ($calificacion) {
                $calificacion->update($valores);
            } else {
                $calificacion = Calificacion::create($valores + [
                    'id_asigna_exp' => $asignacion->id_asigna_exp,
                    'id_persona' => $request->user()->id_persona,
                    'id_experiencia' => $asignacion->id_experiencia,
                ]);
            }

            // Aspectos: se guardan los calificados y se dan de baja los que se dejaron vacíos.
            foreach ($idsAspectos as $idAspecto) {
                $puntuacion = $datos['aspectos'][$idAspecto] ?? null;
                $actual = CalificacionAspecto::where('id_calificacion', $calificacion->id_calificacion)
                    ->where('id_aspecto', $idAspecto)
                    ->first();

                if ($puntuacion) {
                    $actual
                        ? $actual->update(['puntuacion' => $puntuacion])
                        : CalificacionAspecto::create([
                            'id_calificacion' => $calificacion->id_calificacion,
                            'id_aspecto' => $idAspecto,
                            'puntuacion' => $puntuacion,
                        ]);
                } elseif ($actual) {
                    $actual->delete();
                }
            }
        });

        $nombre = $asignacion->experiencia?->nombre ?? 'tu experiencia';

        return redirect()
            ->route('solicitudes.index')
            ->with('ok', "¡Gracias! Guardamos tu calificación de {$nombre}.");
    }

    /** Solo el dueño de la solicitud puede calificar sus experiencias. */
    private function autorizar(Request $request, AsignaExperiencia $asignacion): void
    {
        $asignacion->loadMissing(['solicitud', 'experiencia']);

        abort_unless(
            $asignacion->solicitud && $asignacion->solicitud->id_persona === $request->user()->id_persona,
            404
        );
    }

    /** Devuelve una redirección con el motivo si hoy no se puede calificar o editar. */
    private function validarDisponibilidad(AsignaExperiencia $asignacion, ?Calificacion $calificacion): ?RedirectResponse
    {
        $volver = fn (string $motivo) => redirect()->route('solicitudes.index')->withErrors(['calificacion' => $motivo]);

        if ($calificacion) {
            return $calificacion->esEditable()
                ? null
                : $volver('Ya calificaste esta experiencia y el plazo para editarla terminó. ¡Gracias por tu opinión!');
        }

        if ($asignacion->solicitud?->estado !== 'completada') {
            return $volver('Podrás calificar esta experiencia cuando la reservación esté completada.');
        }

        if (! $asignacion->puedeCalificarse()) {
            $fecha = $asignacion->fechaExperiencia();

            return $volver($fecha && $fecha->isFuture()
                ? 'Podrás calificar esta experiencia después de vivirla.'
                : 'El plazo para calificar esta experiencia terminó.');
        }

        return null;
    }
}
