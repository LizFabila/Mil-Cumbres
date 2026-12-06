<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContenidoInicio;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Contenido de inicio: galería, guías, equipo, clientes y aliados. */
class ContenidoInicioController extends Controller
{
    private const MENSAJES = [
        'titulo.required' => 'Escribe el nombre o la descripción.',
        'titulo.max' => 'El nombre no debe pasar de :max caracteres.',
        'texto.required' => 'Escribe el texto de la tarjeta.',
        'texto.max' => 'El texto no debe pasar de :max caracteres.',
        'imagen.required' => 'Elige una imagen.',
        'imagen.image' => 'El archivo debe ser una imagen.',
        'imagen.mimes' => 'Usa una imagen JPG, PNG o WEBP.',
        'imagen.max' => 'La imagen no debe pesar más de 10 MB.',
        'orden.integer' => 'La posición debe ser un número.',
    ];

    public function index(): View
    {
        try {
            $secciones = collect(ContenidoInicio::SECCIONES)
                ->map(fn ($nombre, $clave) => ContenidoInicio::query()->where('seccion', $clave)
                    ->orderBy('orden')->orderBy('id_contenido_inicio')->get());
            $sinTabla = false;
        } catch (QueryException) {
            $secciones = collect(ContenidoInicio::SECCIONES)->map(fn () => collect());
            $sinTabla = true;
        }

        return view('Dashboard.contenido-inicio.index', compact('secciones', 'sinTabla'));
    }

    /** Agrega una foto, una tarjeta o un logo al final de su sección. */
    public function store(Request $request, string $seccion): RedirectResponse
    {
        abort_unless(array_key_exists($seccion, ContenidoInicio::SECCIONES), 404);

        $datos = $request->validate($this->reglas($seccion, true), self::MENSAJES);

        $item = new ContenidoInicio([
            'seccion' => $seccion,
            'titulo' => $datos['titulo'],
            'texto' => $datos['texto'] ?? null,
            'orden' => (int) ContenidoInicio::where('seccion', $seccion)->max('orden') + 1,
        ]);

        if ($request->hasFile('imagen')) {
            $item->imagen = $request->file('imagen')->store('contenido-inicio', 'public');
        }

        $item->save();

        return $this->volver($seccion, '«'.$item->titulo.'» se agregó a '.ContenidoInicio::SECCIONES[$seccion].'.');
    }

    /** Guarda textos, posición, cambia la imagen o la quita; en colaboradores, también el grupo. */
    public function update(Request $request, ContenidoInicio $contenido): RedirectResponse
    {
        $datos = $request->validate($this->reglas($contenido->seccion, false), self::MENSAJES);

        $contenido->titulo = $datos['titulo'];
        if (array_key_exists('texto', $datos)) {
            $contenido->texto = $datos['texto'];
        }
        if (isset($datos['orden'])) {
            $contenido->orden = $datos['orden'];
        }
        if (in_array($contenido->seccion, ['clientes', 'aliados'], true) && isset($datos['grupo'])) {
            $contenido->seccion = $datos['grupo'];
        }

        if ($request->hasFile('imagen')) {
            $anterior = $contenido->imagen;
            $contenido->imagen = $request->file('imagen')->store('contenido-inicio', 'public');
            $this->borrarSiSubida($anterior);
        } elseif ($request->boolean('quitar_imagen') && in_array($contenido->seccion, ['guias', 'equipo'], true)) {
            $this->borrarSiSubida($contenido->imagen);
            $contenido->imagen = null;
        }

        $contenido->save();

        return $this->volver($contenido->seccion, 'Cambios de «'.$contenido->titulo.'» guardados.');
    }

    public function destroy(ContenidoInicio $contenido): RedirectResponse
    {
        $this->borrarSiSubida($contenido->imagen);
        $contenido->delete();

        return $this->volver($contenido->seccion, '«'.$contenido->titulo.'» se quitó del inicio.');
    }

    private function reglas(string $seccion, bool $nuevo): array
    {
        $imagen = ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];
        $reglas = ['orden' => ['nullable', 'integer', 'min:0', 'max:999']];

        switch ($seccion) {
            case 'galeria':
                $reglas['titulo'] = ['required', 'string', 'max:120'];
                $reglas['imagen'] = array_merge([$nuevo ? 'required' : 'nullable'], $imagen);
                break;
            case 'guias':
            case 'equipo':
                $reglas['titulo'] = ['required', 'string', 'max:80'];
                $reglas['texto'] = ['required', 'string', 'max:300'];
                $reglas['imagen'] = array_merge(['nullable'], $imagen);
                break;
            default: // clientes y aliados
                $reglas['titulo'] = ['required', 'string', 'max:80'];
                $reglas['imagen'] = array_merge([$nuevo ? 'required' : 'nullable'], $imagen);
                $reglas['grupo'] = ['nullable', 'in:clientes,aliados'];
        }

        return $reglas;
    }

    /** Solo se borran las imágenes subidas desde el panel; las originales del proyecto se conservan. */
    private function borrarSiSubida(?string $ruta): void
    {
        if ($ruta && ! str_starts_with($ruta, 'img/')) {
            Storage::disk('public')->delete($ruta);
        }
    }

    private function volver(string $seccion, string $mensaje): RedirectResponse
    {
        return redirect()->to(route('admin.contenido.index').'#seccion-'.$seccion)->with('ok', $mensaje);
    }
}
