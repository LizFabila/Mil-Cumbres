{{-- Danos tu opinión: reseña de una experiencia, con o sin reservación. Cualquier cuenta verificada puede enviarla.
     Tablas: experiencias, calificaciones, calificacion_imagenes --}}

@extends('layouts.app')

@section('titulo', 'Danos tu opinión')

@section('descripcion', 'Cuéntanos cómo te fue en una experiencia de Mil Cumbres.')

@push('estilos')
    <link rel="stylesheet" href="{{ \App\Support\Temas::hoja('calificaciones-milcumbres.css') }}">
@endpush

@section('contenido')
<div class="mc-cal">

    <section class="mc-cal-encabezado">
        <div class="mc-cal-contenedor">
            <span class="mc-cal-eyebrow">TU OPINIÓN</span>
            <h1>Danos tu <em>opinión</em></h1>
        </div>
    </section>

    <section class="mc-cal-cuerpo">
        <div class="mc-cal-contenedor">

            <x-avisos />

            <form method="POST" action="{{ route('resenas.store') }}" class="mc-res-form" enctype="multipart/form-data" novalidate>
                @csrf

                <p class="mc-res-leyenda"><span class="mc-res-req" aria-hidden="true">*</span> Campos obligatorios</p>

                {{-- Experiencia del catálogo u otra escrita a mano --}}
                <div class="mc-res-campo">
                    <label for="res-experiencia">Experiencia <span class="mc-res-req" aria-hidden="true">*</span></label>
                    <select id="res-experiencia" name="id_experiencia" required>
                        <option value="">Elige una experiencia</option>
                        @foreach ($experiencias as $exp)
                            <option value="{{ $exp->id_experiencia }}"
                                @selected((string) old('id_experiencia', $preseleccion) === (string) $exp->id_experiencia)>
                                {{ $exp->nombre }}
                            </option>
                        @endforeach
                        <option value="otra" @selected(old('id_experiencia') === 'otra')>Otra experiencia…</option>
                    </select>
                    <button type="button" id="res-atajo-otra" class="mc-res-atajo" @if (old('id_experiencia') === 'otra') hidden @endif>
                        ¿No está tu experiencia en la lista? <span class="mc-res-atajo__otra">Otra experiencia</span>
                    </button>
                </div>

                <div class="mc-res-campo" id="res-otra" @if (old('id_experiencia') !== 'otra') hidden @endif>
                    <label for="res-otra-nombre">Nombre de la experiencia <span class="mc-res-req" aria-hidden="true">*</span></label>
                    <input id="res-otra-nombre" type="text" name="otra_experiencia" maxlength="120" value="{{ old('otra_experiencia') }}">
                </div>

                {{-- Calificación: cinco estrellas. Se muestran en orden inverso para que el relleno vaya de izquierda a derecha. --}}
                <fieldset class="mc-res-estrellas">
                    <legend>Calificación <span class="mc-res-req" aria-hidden="true">*</span></legend>
                    <div class="mc-res-estrellas__fila">
                        @foreach ([5, 4, 3, 2, 1] as $n)
                            <input type="radio" name="estrellas" id="res-est-{{ $n }}" value="{{ $n }}" class="mc-res-sr" required
                                @checked((int) old('estrellas') === $n)>
                            <label for="res-est-{{ $n }}" data-texto="{{ $n }} · {{ $etiquetas[$n] }}" title="{{ $n }} · {{ $etiquetas[$n] }}">
                                <span class="mc-res-sr">{{ $n }} {{ $n === 1 ? 'estrella' : 'estrellas' }}</span>★
                            </label>
                        @endforeach
                    </div>
                    <p class="mc-res-estrellas__texto" id="res-est-texto" aria-live="polite"></p>
                </fieldset>

                <div class="mc-res-campo">
                    <label for="res-comentario">Comentario <span class="mc-res-req" aria-hidden="true">*</span></label>
                    <textarea id="res-comentario" name="comentario" rows="5" maxlength="1500" required>{{ old('comentario') }}</textarea>
                </div>

                {{-- Fotos: botón circular con + junto al texto; el input real va oculto pero accesible por teclado --}}
                <div class="mc-res-campo">
                    <span class="mc-res-etiqueta">Fotos <small>(opcional)</small></span>
                    <input id="res-fotos" type="file" name="imagenes[]" class="mc-res-sr" accept="image/jpeg,image/png,image/webp" multiple>
                    <label for="res-fotos" class="mc-res-fotos">
                        <span class="mc-res-fotos__mas" aria-hidden="true">+</span>
                        <span>Agregar Fotos</span>
                    </label>
                    <small id="res-fotos-conteo" class="mc-res-conteo" aria-live="polite">Hasta 15 fotos · JPG, PNG o WEBP · 5 MB cada una</small>
                </div>

                <label class="mc-res-check">
                    <input type="checkbox" name="permite_publicar" value="1" required @checked(old('permite_publicar'))>
                    <span>Autorizo que mi comentario se publique en el sitio. <span class="mc-res-req" aria-hidden="true">*</span></span>
                </label>

                <button type="submit" class="mc-cal-invita__boton mc-res-enviar">Publicar reseña</button>
            </form>
        </div>
    </section>

</div>
@endsection

@push('scripts')
    <script>
        (function () {
            // Experiencia: "Otra" muestra y exige el nombre; el atajo subrayado hace lo mismo.
            var sel = document.getElementById('res-experiencia');
            var otra = document.getElementById('res-otra');
            var otraInput = document.getElementById('res-otra-nombre');
            var atajo = document.getElementById('res-atajo-otra');
            function alternar() {
                var esOtra = sel.value === 'otra';
                otra.hidden = !esOtra;
                atajo.hidden = esOtra;
                otraInput.required = esOtra;
            }
            sel.addEventListener('change', alternar);
            atajo.addEventListener('click', function () {
                sel.value = 'otra';
                alternar();
                otraInput.focus();
            });
            alternar();

            // Estrellas: muestra el texto de la calificación elegida.
            var estrellas = document.querySelectorAll('.mc-res-estrellas input[name="estrellas"]');
            var texto = document.getElementById('res-est-texto');
            function pintarTexto() {
                var marcada = document.querySelector('.mc-res-estrellas input[name="estrellas"]:checked');
                texto.textContent = marcada ? marcada.nextElementSibling.getAttribute('data-texto') : 'Toca una estrella para calificar';
            }
            estrellas.forEach(function (r) { r.addEventListener('change', pintarTexto); });
            pintarTexto();

            // Fotos: cuenta las elegidas y avisa si pasan de 15.
            var fotos = document.getElementById('res-fotos');
            var conteo = document.getElementById('res-fotos-conteo');
            fotos.addEventListener('change', function () {
                var n = fotos.files.length;
                if (n > 15) {
                    conteo.textContent = 'Elegiste ' + n + ' fotos. El máximo es 15; quita algunas.';
                } else if (n) {
                    conteo.textContent = n + (n === 1 ? ' foto seleccionada' : ' fotos seleccionadas');
                } else {
                    conteo.textContent = 'Hasta 15 fotos · JPG, PNG o WEBP · 5 MB cada una';
                }
            });
        })();
    </script>
@endpush
