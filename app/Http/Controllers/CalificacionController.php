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
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** C16 · Calificar una experiencia vivida. */
class CalificacionController extends Controller
{
    /** Formulario para reseñar cualquier experiencia, con o sin reservación, y resumen de reseñas. */
    public function nueva(Request $request): View
    {
        return view('Calificaciones.resenas-nueva', [
            'experiencias' => Experiencia::orderBy('nombre')->get(['id_experiencia', 'nombre']),
            'etiquetas' => Calificacion::ETIQUETAS_ESTRELLAS,
            'preseleccion' => (int) $request->query('experiencia'),
            'resumen' => Calificacion::metricas(Calificacion::query()->vigentes()),
        ]);
    }

    /**
     * Guarda una reseña sin reservación: experiencia del catálogo u otra escrita a mano,
     * hasta 15 fotos. Una por persona y experiencia. Se publica al momento.
     */
    public function guardarGeneral(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'id_experiencia' => ['required', 'string', 'max:20'],
            'otra_experiencia' => ['nullable', 'string', 'max:120'],
            'estrellas' => ['required', 'integer', 'between:1,5'],
            'comentario' => ['nullable', 'string', 'max:1500'],
            'permite_publicar' => ['accepted'],
            'imagenes' => ['nullable', 'array', 'max:15'],
            'imagenes.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'id_experiencia.required' => 'Elige la experiencia que quieres reseñar.',
            'estrellas.required' => 'Elige de 1 a 5 estrellas.',
            'permite_publicar.accepted' => 'Autoriza la publicación de tu comentario para enviar tu reseña.',
            'comentario.max' => 'El comentario puede tener hasta 1,500 caracteres.',
            'imagenes.max' => 'Puedes subir hasta 15 fotos.',
            'imagenes.*.image' => 'Las fotos deben ser JPG, PNG o WEBP.',
            'imagenes.*.max' => 'Cada foto puede pesar hasta 5 MB.',
        ]);

        $usuario = $request->user();
        $esOtra = $datos['id_experiencia'] === 'otra';
        $idExperiencia = null;
        $otra = null;

        if ($esOtra) {
            $otra = trim((string) ($datos['otra_experiencia'] ?? ''));
            if ($otra === '') {
                return back()->withInput()->withErrors(['otra_experiencia' => 'Escribe el nombre de la experiencia.']);
            }

            $yaReseno = Calificacion::where('id_persona', $usuario->id_persona)
                ->whereRaw('LOWER(otra_experiencia) = ?', [mb_strtolower($otra)])
                ->exists();
        } else {
            $idExperiencia = (int) $datos['id_experiencia'];
            if (! Experiencia::whereKey($idExperiencia)->exists()) {
                return back()->withInput()->withErrors(['id_experiencia' => 'Esa experiencia ya no está disponible.']);
            }

            // Cuenta también las reseñas que ya dio por una reservación de esa experiencia.
            $yaReseno = Calificacion::where('id_persona', $usuario->id_persona)
                ->where('id_experiencia', $idExperiencia)
                ->exists();
        }

        if ($yaReseno) {
            return back()->withInput()->withErrors([
                'id_experiencia' => 'Ya tienes una reseña de esta experiencia. Puedes editarla desde Mis solicitudes.',
            ]);
        }

        $calificacion = Calificacion::create([
            'id_asigna_exp' => null,
            'id_persona' => $usuario->id_persona,
            'id_experiencia' => $idExperiencia,
            'otra_experiencia' => $otra,
            'estrellas' => $datos['estrellas'],
            'comentario' => filled($datos['comentario'] ?? null) ? trim($datos['comentario']) : null,
            'permite_publicar' => true,
            'estado' => 'publicada',
        ]);

        $carpeta = public_path('img/resenas');
        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        foreach ($request->file('imagenes', []) as $foto) {
            $nombre = Str::uuid().'.'.$foto->extension();
            $foto->move($carpeta, $nombre);
            $calificacion->imagenes()->create(['ruta' => 'img/resenas/'.$nombre]);
        }

        return redirect()->route('resenas.nueva')->with('ok', '¡Gracias! Publicamos tu reseña.');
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
