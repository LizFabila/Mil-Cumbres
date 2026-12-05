{{-- Servicios de inicio: imagen de cada tarjeta de «Servicios» de la página de inicio.
     Tabla: servicios_inicio (columna imagen). Textos: config/servicios_inicio.php --}}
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
        <p>Cambia la imagen de cada tarjeta de la sección «Servicios». Los textos no se editan desde aquí. Para una foto que se vea bien, usa una imagen vertical de al menos 900 px de alto.</p>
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
                        <label for="imagen-{{ $servicio->id_servicio_inicio }}">Nueva imagen (JPG, PNG o WEBP, máx. 4 MB)</label>
                        <input type="file" name="imagen" id="imagen-{{ $servicio->id_servicio_inicio }}" accept="image/jpeg,image/png,image/webp" required>
                        <button type="submit" class="mc-svi__boton">Subir imagen</button>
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

</div>
@endsection
