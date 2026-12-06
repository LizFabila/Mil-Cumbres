<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Temporada;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Temporadas: textos del riel naranja que corre debajo de la barra superior del sitio. */
class TemporadaController extends Controller
{
    public function index(): View
    {
        return view('Dashboard.temporadas.index', [
            'temporadas' => Temporada::query()->orderBy('orden')->orderBy('id_temporada')->get(),
            'activos' => Temporada::activos(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);

        Temporada::create([
            'texto' => $datos['texto'],
            'activa' => true,
            'orden' => (int) Temporada::max('orden') + 1,
        ]);

        return redirect()->route('admin.temporadas.index')->with('ok', 'Texto agregado. Ya se ve en el sitio.');
    }

    public function update(Request $request, Temporada $temporada): RedirectResponse
    {
        $temporada->update($this->validar($request));

        return redirect()->route('admin.temporadas.index')->with('ok', 'Texto actualizado.');
    }

    /** Muestra u oculta el texto sin borrarlo. */
    public function activa(Temporada $temporada): RedirectResponse
    {
        $temporada->update(['activa' => ! $temporada->activa]);

        return back()->with('ok', $temporada->activa
            ? 'Texto visible en el sitio.'
            : 'Texto oculto. Ya no aparece en el sitio.');
    }

    public function destroy(Temporada $temporada): RedirectResponse
    {
        $temporada->delete();

        return back()->with('ok', 'Texto eliminado.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'texto' => ['required', 'string', 'max:200'],
        ], [
            'texto.required' => 'Escribe el texto que verá el cliente.',
            'texto.max' => 'El texto no debe pasar de 200 caracteres.',
        ]);
    }
}
