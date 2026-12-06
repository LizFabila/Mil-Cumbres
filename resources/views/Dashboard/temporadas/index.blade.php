{{-- Temporadas: textos del riel naranja que corre debajo de la barra superior del sitio.
     Tabla: temporadas. Solo texto; se muestran los textos visibles, en orden. --}}
@extends('layouts.admin')

@section('titulo', 'Temporadas')

@push('estilos')
    <link rel="stylesheet" href="{{ \App\Support\Temas::hoja('temporadas-riel-milcumbres.css') }}">
    <style>
        .temp-adm-fila { display: flex; gap: .5rem; align-items: center; }
        .temp-adm-fila .control { flex: 1; min-width: 0; }
        .temp-adm-form { margin-top: .75rem; }
        .temp-adm-estado { font-size: 12px; font-weight: 700; color: #6b6b6b; }
        .temp-adm-estado--visible { color: #176954; }
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('js/temporadas-riel.js') }}?v={{ @filemtime(public_path('js/temporadas-riel.js')) }}" defer></script>
@endpush

@section('contenido')
<div class="admin-cabecera">
    <div>
        <h1>Temporadas</h1>
        <p>Escribe las experiencias que están en auge en cada temporada. Los clientes las ven en una franja naranja debajo de la barra superior, pasando de derecha a izquierda.</p>
    </div>
</div>

<section class="panel">
    <h2>Vista previa</h2>
    @if ($activos->isNotEmpty())
        <x-riel-temporadas :textos="$activos" />
    @else
        <p class="texto-suave mb-0">No hay textos visibles: la franja no se muestra en el sitio.</p>
    @endif
</section>

<section class="panel">
    <h2>Agregar texto</h2>
    <form method="POST" action="{{ route('admin.temporadas.store') }}" class="temp-adm-form">
        @csrf
        <label for="texto-nuevo">Texto para el cliente (máx. 200 caracteres)</label>
        <div class="temp-adm-fila">
            <input class="control" type="text" id="texto-nuevo" name="texto" maxlength="200" required
                   placeholder="Ej. Salidas para colectas de hongos «Inmersión en el bosque otomí»">
            <button type="submit" class="btn btn--primario">Agregar</button>
        </div>
    </form>
</section>

<div class="tabla-envoltura">
    <table class="tabla">
        <thead>
        <tr><th>Texto</th><th>Estado</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($temporadas as $temporada)
            <tr>
                <td>
                    <form method="POST" action="{{ route('admin.temporadas.update', $temporada) }}" class="temp-adm-fila">
                        @csrf
                        @method('PUT')
                        <input class="control" type="text" name="texto" maxlength="200" required
                               value="{{ $temporada->texto }}" aria-label="Texto de la temporada">
                        <button type="submit" class="btn btn--secundario btn--chico">Guardar</button>
                    </form>
                </td>
                <td>
                    @if ($temporada->activa)
                        <span class="temp-adm-estado temp-adm-estado--visible">Visible</span>
                    @else
                        <span class="temp-adm-estado">Oculto</span>
                    @endif
                </td>
                <td>
                    <div class="acciones-tabla">
                        <form method="POST" action="{{ route('admin.temporadas.activa', $temporada) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn--secundario btn--chico">{{ $temporada->activa ? 'Ocultar' : 'Mostrar' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.temporadas.destroy', $temporada) }}"
                              onsubmit="return confirm('¿Eliminar este texto de temporada?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn--peligro btn--chico">Eliminar</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="3" class="vacio">Aún no hay textos de temporada. Agrega el primero arriba.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
