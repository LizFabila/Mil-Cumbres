{{-- Contenido de inicio: galería, guías, equipo, clientes y aliados.
     Tabla: contenido_inicio. Contenido inicial: App\Models\ContenidoInicio::predeterminados() --}}
@extends('layouts.admin')

@section('titulo', 'Contenido de inicio')

@push('estilos')
    <link rel="stylesheet" href="{{ \App\Support\Temas::hoja('admin-servicios-milcumbres.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Temas::hoja('admin-contenido-milcumbres.css') }}">
@endpush

@php

    // Qué pide cada sección
    $config = [
        'galeria' => ['ayuda' => 'Fotos del carrusel «Momentos en el territorio». Usa fotos horizontales de al menos 1200 px de ancho.',
                      'titulo' => 'Descripción de la foto', 'texto' => false, 'imagen' => 'Foto', 'nuevo' => 'Agregar foto', 'vacia' => 'foto'],
        'guias'   => ['ayuda' => 'Tarjetas de «Guías turísticas»: nombre, resumen y foto. Si una tarjeta no tiene foto, se muestra el espacio vacío.',
                      'titulo' => 'Nombre del guía', 'texto' => true, 'imagen' => 'Foto (opcional)', 'nuevo' => 'Agregar guía', 'vacia' => 'retrato'],
        'equipo'  => ['ayuda' => 'Tarjetas de «Equipo»: rol, descripción y foto.',
                      'titulo' => 'Rol', 'texto' => true, 'imagen' => 'Foto (opcional)', 'nuevo' => 'Agregar integrante', 'vacia' => 'retrato'],
        'clientes'=> ['ayuda' => 'Logos que aparecen en «Nuestros clientes». Usa PNG con fondo transparente.',
                      'titulo' => 'Nombre', 'texto' => false, 'imagen' => 'Logo', 'nuevo' => 'Agregar cliente', 'vacia' => 'logo'],
        'aliados' => ['ayuda' => 'Logos que aparecen en «Nuestros aliados». Usa PNG con fondo transparente.',
                      'titulo' => 'Nombre', 'texto' => false, 'imagen' => 'Logo', 'nuevo' => 'Agregar aliado', 'vacia' => 'logo'],
    ];
@endphp

@section('contenido')
<div class="mc-svi mc-cti">

    <header class="mc-svi__cabecera">
        <span class="mc-svi__eyebrow">CONTENIDO · INICIO</span>
        <h1>Contenido <em>de inicio.</em></h1>
        <p>Cambia las fotos de la galería, las tarjetas de guías y del equipo, y los logos de clientes y aliados. Los cambios se ven en el inicio al momento.</p>
    </header>

    <nav class="mc-cti__indice" aria-label="Secciones">
        @foreach (\App\Models\ContenidoInicio::SECCIONES as $clave => $nombre)
            <a href="#seccion-{{ $clave }}">{{ $nombre }} <span>{{ $secciones[$clave]->count() }}</span></a>
        @endforeach
    </nav>

    @if (session('ok'))
        <p class="mc-svi__aviso mc-svi__aviso--ok" role="status">{{ session('ok') }}</p>
    @endif

    @if ($errors->any())
        <p class="mc-svi__aviso mc-svi__aviso--error" role="alert">{{ $errors->first() }}</p>
    @endif

    @if ($sinTabla)
        <p class="mc-svi__aviso mc-svi__aviso--error" role="alert">
            Falta crear la tabla del contenido. Corre <code>php artisan migrate</code> en la carpeta del proyecto y recarga esta página.
        </p>
    @endif

    @foreach (\App\Models\ContenidoInicio::SECCIONES as $seccion => $nombre)
        @php $c = $config[$seccion]; @endphp

        <section class="mc-cti__seccion" id="seccion-{{ $seccion }}" aria-labelledby="titulo-{{ $seccion }}">
            <header class="mc-cti__seccion-cabecera">
                <h2 id="titulo-{{ $seccion }}">{{ $nombre }}</h2>
                <p>{{ $c['ayuda'] }}</p>
            </header>

            <ul class="mc-cti__grid mc-cti__grid--{{ $c['vacia'] }}">
                @forelse ($secciones[$seccion] as $item)
                    @php $id = $item->id_contenido_inicio; @endphp
                    <li class="mc-cti__item">
                        <div class="mc-cti__vista mc-cti__vista--{{ $c['vacia'] }}">
                            @if ($item->url_imagen)
                                <img src="{{ $item->url_imagen }}" alt="" loading="lazy">
                            @else
                                <span class="mc-cti__sin-foto">Sin foto</span>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('admin.contenido.update', $item) }}" enctype="multipart/form-data" class="mc-cti__form">
                            @csrf
                            @method('PUT')

                            <label for="titulo-{{ $id }}">{{ $c['titulo'] }}</label>
                            <input type="text" name="titulo" id="titulo-{{ $id }}" value="{{ $item->titulo }}" maxlength="{{ $seccion === 'galeria' ? 120 : 80 }}" required>

                            @if ($c['texto'])
                                <label for="texto-{{ $id }}">Texto de la tarjeta</label>
                                <textarea name="texto" id="texto-{{ $id }}" rows="3" maxlength="300" required>{{ $item->texto }}</textarea>
                            @endif

                            <div class="mc-cti__fila">
                                <div>
                                    <label for="orden-{{ $id }}">Posición</label>
                                    <input type="number" name="orden" id="orden-{{ $id }}" value="{{ $item->orden }}" min="0" max="999">
                                </div>

                                @if (in_array($seccion, ['clientes', 'aliados']))
                                    <div>
                                        <label for="grupo-{{ $id }}">Mostrar en</label>
                                        <select name="grupo" id="grupo-{{ $id }}">
                                            <option value="clientes" @selected($seccion === 'clientes')>Clientes</option>
                                            <option value="aliados" @selected($seccion === 'aliados')>Aliados</option>
                                        </select>
                                    </div>
                                @endif
                            </div>

                            <label for="imagen-{{ $id }}">Cambiar {{ strtolower(str_replace(' (opcional)', '', $c['imagen'])) }}</label>
                            <input type="file" name="imagen" id="imagen-{{ $id }}" accept="image/jpeg,image/png,image/webp">

                            @if ($c['texto'] && $item->imagen)
                                <label class="mc-cti__check">
                                    <input type="checkbox" name="quitar_imagen" value="1"> Quitar la foto
                                </label>
                            @endif

                            <div class="mc-cti__acciones">
                                <button type="submit" class="mc-svi__boton">Guardar</button>
                                <button type="submit" form="borrar-{{ $id }}" class="mc-cti__borrar">Quitar</button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('admin.contenido.destroy', $item) }}" id="borrar-{{ $id }}"
                              onsubmit="return confirm('¿Quitar «{{ addslashes($item->titulo) }}» del inicio?')">
                            @csrf
                            @method('DELETE')
                        </form>
                    </li>
                @empty
                    <li class="mc-cti__vacio">Todavía no hay elementos en esta sección.</li>
                @endforelse
            </ul>

            <details class="mc-cti__nuevo">
                <summary>+ {{ $c['nuevo'] }}</summary>
                <form method="POST" action="{{ route('admin.contenido.store', $seccion) }}" enctype="multipart/form-data" class="mc-cti__form">
                    @csrf
                    <label for="nuevo-titulo-{{ $seccion }}">{{ $c['titulo'] }}</label>
                    <input type="text" name="titulo" id="nuevo-titulo-{{ $seccion }}" maxlength="{{ $seccion === 'galeria' ? 120 : 80 }}" required>

                    @if ($c['texto'])
                        <label for="nuevo-texto-{{ $seccion }}">Texto de la tarjeta</label>
                        <textarea name="texto" id="nuevo-texto-{{ $seccion }}" rows="3" maxlength="300" required></textarea>
                    @endif

                    <label for="nuevo-imagen-{{ $seccion }}">{{ $c['imagen'] }} (JPG, PNG o WEBP, máx. 10 MB)</label>
                    <input type="file" name="imagen" id="nuevo-imagen-{{ $seccion }}" accept="image/jpeg,image/png,image/webp" @required(! $c['texto'])>

                    <div class="mc-cti__acciones">
                        <button type="submit" class="mc-svi__boton">{{ $c['nuevo'] }}</button>
                    </div>
                </form>
            </details>
        </section>
    @endforeach

</div>
@endsection
