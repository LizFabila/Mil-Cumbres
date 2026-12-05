{{-- Reseña de una experiencia, con o sin reservación. Cualquier cuenta verificada puede enviarla.
     Tablas: experiencias, calificaciones --}}

@extends('layouts.app')

@section('titulo', 'Escribe una reseña')

@section('descripcion', 'Cuéntanos cómo te fue en una experiencia de Mil Cumbres.')

@push('estilos')
    <link rel="stylesheet" href="{{ \App\Support\Temas::hoja('calificaciones-milcumbres.css') }}">
@endpush

@section('contenido')
<div class="mc-cal">

    <section class="mc-cal-encabezado">
        <div class="mc-cal-contenedor">
            <nav class="mc-cal-migas" aria-label="Migas de pan">
                <a href="{{ route('resenas.index') }}">Reseñas</a>
                <span aria-hidden="true">/</span>
                <span>Escribir</span>
            </nav>

            <span class="mc-cal-eyebrow">TU OPINIÓN</span>
            <h1>Escribe tu <em>reseña</em></h1>
            <p>Solo las estrellas son obligatorias. Puedes reseñar una experiencia una sola vez.</p>
        </div>
    </section>

    <section class="mc-cal-cuerpo">
        <div class="mc-cal-contenedor">
            <x-avisos />

            <form method="POST" action="{{ route('resenas.store') }}" class="mc-res-form" novalidate>
                @csrf

                <label class="mc-res-campo">
                    <span>Experiencia</span>
                    <select name="id_experiencia" required>
                        <option value="">Elige una experiencia</option>
                        @foreach ($experiencias as $exp)
                            <option value="{{ $exp->id_experiencia }}"
                                @selected((int) old('id_experiencia', $preseleccion) === (int) $exp->id_experiencia)>
                                {{ $exp->nombre }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label class="mc-res-campo">
                    <span>Calificación</span>
                    <select name="estrellas" required>
                        <option value="">Elige de 1 a 5</option>
                        @foreach ([5, 4, 3, 2, 1] as $n)
                            <option value="{{ $n }}" @selected((int) old('estrellas') === $n)>
                                {{ $n }} · {{ $etiquetas[$n] }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label class="mc-res-campo">
                    <span>Comentario <small>(opcional)</small></span>
                    <textarea name="comentario" rows="5" maxlength="1500">{{ old('comentario') }}</textarea>
                </label>

                <label class="mc-res-check">
                    <input type="checkbox" name="permite_publicar" value="1" @checked(old('permite_publicar'))>
                    <span>Autorizo que mi comentario se publique en el sitio.</span>
                </label>

                <button type="submit" class="mc-cal-invita__boton mc-res-enviar">Publicar reseña</button>
            </form>
        </div>
    </section>

</div>
@endsection
