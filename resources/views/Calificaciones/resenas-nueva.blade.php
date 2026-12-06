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

            @if ($resumen['total'])
                <section class="mc-res-resumen" aria-label="Resumen de reseñas">
                    <div class="mc-res-resumen__nota">
                        <strong>{{ number_format($resumen['promedio'], 1, ',', '') }}</strong>
                        <span class="mc-res-resumen__estrellas" aria-label="{{ number_format($resumen['promedio'], 1, ',', '') }} de 5 estrellas">
                            {{ str_repeat('★', (int) round($resumen['promedio'])) }}{{ str_repeat('☆', 5 - (int) round($resumen['promedio'])) }}
                        </span>
                        <small>({{ $resumen['total'] }})</small>
                    </div>
                    <ul class="mc-res-resumen__barras">
                        @foreach ([5, 4, 3, 2, 1] as $n)
                            @php $cantidad = $resumen['distribucion'][$n] ?? 0; @endphp
                            <li>
                                <span>{{ $n }}</span>
                                <span class="mc-res-resumen__pista"><i style="width: {{ round($cantidad / $resumen['total'] * 100) }}%"></i></span>
                                <span>{{ $cantidad }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <x-avisos />

            <form method="POST" action="{{ route('resenas.store') }}" class="mc-res-form" enctype="multipart/form-data" novalidate>
                @csrf

                <label class="mc-res-campo">
                    <span>Experiencia</span>
                    <select name="id_experiencia" id="res-experiencia" required>
                        <option value="">Elige una experiencia</option>
                        @foreach ($experiencias as $exp)
                            <option value="{{ $exp->id_experiencia }}"
                                @selected((string) old('id_experiencia', $preseleccion) === (string) $exp->id_experiencia)>
                                {{ $exp->nombre }}
                            </option>
                        @endforeach
                        <option value="otra" @selected(old('id_experiencia') === 'otra')>Otra experiencia…</option>
                    </select>
                </label>

                <label class="mc-res-campo" id="res-otra" @if (old('id_experiencia') !== 'otra') hidden @endif>
                    <span>Nombre de la experiencia</span>
                    <input type="text" name="otra_experiencia" maxlength="120" value="{{ old('otra_experiencia') }}">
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

                <label class="mc-res-campo">
                    <span>Fotos <small>(opcional, hasta 15 · JPG, PNG o WEBP)</small></span>
                    <input type="file" name="imagenes[]" accept="image/jpeg,image/png,image/webp" multiple>
                </label>

                <label class="mc-res-check">
                    <input type="checkbox" name="permite_publicar" value="1" required @checked(old('permite_publicar'))>
                    <span>Autorizo que mi comentario se publique en el sitio.</span>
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
            var sel = document.getElementById('res-experiencia');
            var otra = document.getElementById('res-otra');
            function alternar() { otra.hidden = sel.value !== 'otra'; }
            sel.addEventListener('change', alternar);
            alternar();
        })();
    </script>
@endpush
