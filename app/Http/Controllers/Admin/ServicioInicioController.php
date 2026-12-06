<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuienesSomos;
use App\Models\ServicioInicio;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServicioInicioController extends Controller
{
    /** Servicios de inicio: imagen de cada tarjeta de «Servicios» */
    public function index(): View
    {
        // Si falta correr la migración, la página avisa en lugar de fallar.
        try {
            $servicios = ServicioInicio::query()->orderBy('orden')->get();
            $sinTabla = false;
        } catch (QueryException) {
            $servicios = collect();
            $sinTabla = true;
        }

        $quienes = QuienesSomos::porClave();

        return view('Dashboard.servicios-inicio.index', compact('servicios', 'sinTabla', 'quienes'));
    }

    /** Sube una imagen nueva o, con «restablecer», vuelve a la imagen por defecto. */
    public function update(Request $request, ServicioInicio $servicio): RedirectResponse
    {
        if ($request->boolean('restablecer')) {
            $anterior = $servicio->imagen;
            $servicio->update(['imagen' => null]);
            $this->borrarArchivo($anterior);

            return redirect()->route('admin.servicios.index')
                ->with('ok', "«{$servicio->nombre}» vuelve a su imagen original.");
        }

        $request->validate([
            'imagen' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'imagen.required' => 'Elige una imagen.',
            'imagen.image' => 'El archivo debe ser una imagen.',
            'imagen.mimes' => 'Usa una imagen JPG, PNG o WEBP.',
            'imagen.max' => 'La imagen no debe pesar más de 10 MB.',
        ]);

        $anterior = $servicio->imagen;
        $nueva = $request->file('imagen')->store('servicios-inicio', 'public');
        $servicio->update(['imagen' => $nueva]);
        $this->borrarArchivo($anterior);

        return redirect()->route('admin.servicios.index')
            ->with('ok', "Imagen de «{$servicio->nombre}» actualizada.");
    }

    /** Cambia el texto principal y la descripción que aparece al abrir la tarjeta. */
    public function textos(Request $request, ServicioInicio $servicio): RedirectResponse
    {
        $datos = $request->validate([
            'texto' => ['required', 'string', 'max:400'],
            'detalle' => ['required', 'string', 'max:600'],
        ], [
            'texto.required' => 'Escribe el texto principal.',
            'texto.max' => 'El texto principal no debe pasar de 400 caracteres.',
            'detalle.required' => 'Escribe la descripción.',
            'detalle.max' => 'La descripción no debe pasar de 600 caracteres.',
        ]);

        $servicio->update($datos);

        return redirect()->route('admin.servicios.index')
            ->with('ok', "Textos de «{$servicio->nombre}» guardados.");
    }

    /** Cambia solo el texto de «Dirección de viaje» o de «Valores». En Valores, cada línea es un valor. */
    public function quienesSomos(Request $request, string $clave): RedirectResponse
    {
        abort_unless(array_key_exists($clave, QuienesSomos::TITULOS), 404);

        $datos = $request->validate([
            'texto' => ['required', 'string', 'max:600'],
        ], [
            'texto.required' => 'Escribe el texto.',
            'texto.max' => 'El texto no debe pasar de 600 caracteres.',
        ]);

        $texto = $clave === 'valores'
            ? implode("\n", array_values(array_filter(
                array_map('trim', preg_split('/\r\n|\r|\n/', $datos['texto'])),
                fn ($l) => $l !== ''
            )))
            : trim($datos['texto']);

        if ($texto === '') {
            throw ValidationException::withMessages(['texto' => 'Escribe al menos un valor.']);
        }

        QuienesSomos::updateOrCreate(['clave' => $clave], ['texto' => $texto]);

        return redirect()->route('admin.servicios.index')
            ->with('ok', 'Texto de «'.QuienesSomos::TITULOS[$clave].'» guardado.');
    }

    /** Borra la foto anterior solo si era un archivo subido (no la original del repo). */
    private function borrarArchivo(?string $ruta): void
    {
        if ($ruta && ! str_starts_with($ruta, 'http')) {
            Storage::disk('public')->delete($ruta);
        }
    }
}
