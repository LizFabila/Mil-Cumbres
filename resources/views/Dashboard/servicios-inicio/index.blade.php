{{-- Servicios de inicio: imagen de cada tarjeta de «Servicios» de la página de inicio.
     Tabla: servicios_inicio (imagen, texto y descripción). Valores iniciales: config/servicios_inicio.php --}}
@extends('layouts.admin')

@section('titulo', 'Servicios de inicio')

@push('estilos')
    <link rel="stylesheet" href="{{ \App\Support\Temas::hoja('admin-servicios-milcumbres.css') }}">
@endpush

@section('contenido')
<div class="mc-svi">

    <header class="mc-svi__cabecera">
        <span class="mc-svi__eyebrow">CONTENIDO · INICIO</span>
        <h1>Servicios <em>de inicio.</em></h1>
        <p>Cambia la imagen y los textos de cada tarjeta de la sección «Servicios». El nombre no se edita. Para una foto que se vea bien, usa una imagen vertical de al menos 900 px de alto.</p>
    </header>

    @if (session('ok'))
        <p class="mc-svi__aviso mc-svi__aviso--ok" role="status">{{ session('ok') }}</p>
    @endif

    @if ($errors->any())
        <p class="mc-svi__aviso mc-svi__aviso--error" role="alert">{{ $errors->first() }}</p>
    @endif

    @if ($sinTabla)
        <p class="mc-svi__aviso mc-svi__aviso--error" role="alert">
            Falta crear la tabla de servicios. Corre <code>php artisan migrate</code> en la carpeta del proyecto y recarga esta página.
        </p>
    @endif

    <ul class="mc-svi__lista">
        @foreach ($servicios as $servicio)
            <li class="mc-svi__item">
                <div class="mc-svi__vista">
                    <img src="{{ $servicio->url_imagen }}" alt="Vista previa de {{ $servicio->nombre }}" loading="lazy">
                </div>

                <div class="mc-svi__datos">
                    <h2>{{ $servicio->nombre }}</h2>
                    <p class="mc-svi__estado">
                        {{ $servicio->imagen ? 'Imagen subida desde el panel' : 'Imagen original' }}
                    </p>

                    <form method="POST" action="{{ route('admin.servicios.update', $servicio) }}" enctype="multipart/form-data" class="mc-svi__form">
                        @csrf
                        @method('PUT')
                        <label for="imagen-{{ $servicio->id_servicio_inicio }}">Nueva imagen (JPG, PNG o WEBP, máx. 10 MB)</label>
                        <input type="file" name="imagen" id="imagen-{{ $servicio->id_servicio_inicio }}" accept="image/jpeg,image/png,image/webp" required>
                        <button type="submit" class="mc-svi__boton">Subir imagen</button>
                    </form>

                    <form method="POST" action="{{ route('admin.servicios.textos', $servicio) }}" class="mc-svi__form mc-svi__textos">
                        @csrf
                        @method('PUT')
                        <label for="texto-{{ $servicio->id_servicio_inicio }}">Texto principal (máx. 400 caracteres)</label>
                        <textarea name="texto" id="texto-{{ $servicio->id_servicio_inicio }}" rows="3" maxlength="400" required>{{ $servicio->texto }}</textarea>
                        <label for="detalle-{{ $servicio->id_servicio_inicio }}">Descripción al abrir la tarjeta (máx. 600 caracteres)</label>
                        <textarea name="detalle" id="detalle-{{ $servicio->id_servicio_inicio }}" rows="5" maxlength="600" required>{{ $servicio->detalle }}</textarea>
                        <button type="submit" class="mc-svi__boton">Guardar textos</button>
                    </form>

                    @if ($servicio->imagen)
                        <form method="POST" action="{{ route('admin.servicios.update', $servicio) }}" class="mc-svi__restablecer">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="restablecer" value="1">
                            <button type="submit" class="mc-svi__secundario">Usar la imagen original</button>
                        </form>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>


    <section class="mc-svi__quienes" aria-labelledby="quienes-encabezado">
        <header class="mc-svi__cabecera">
            <span class="mc-svi__eyebrow">CONTENIDO · INICIO</span>
            <h2 id="quienes-encabezado">¿Quiénes <em>somos?</em></h2>
            <p>Edita el texto de cada tarjeta. Los títulos son fijos. En Valores, escribe un valor por línea.</p>
        </header>

        <ul class="mc-svi__lista">
            @foreach ($quienes as $clave => $item)
                <li class="mc-svi__item">
                    <div class="mc-svi__form mc-svi__textos">
                        <p class="mc-svi__titulo-fijo"><strong>{{ \App\Models\QuienesSomos::TITULOS[$clave] }}</strong> <small>· título fijo</small></p>
                        <form method="POST" action="{{ route('admin.quienes.update', $clave) }}">
                            @csrf
                            @method('PUT')
                            <label for="quienes-texto-{{ $clave }}">{{ $clave === 'valores' ? 'Valores, uno por línea (máx. 600 caracteres)' : 'Texto (máx. 600 caracteres)' }}</label>
                            <textarea name="texto" id="quienes-texto-{{ $clave }}" rows="{{ $clave === 'valores' ? 6 : 4 }}" maxlength="600" required>{{ $clave === 'valores' ? implode("\n", $item->lineas()) : $item->texto }}</textarea>
                            <button type="submit" class="mc-svi__boton">Guardar texto</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

</div>
@endsection
