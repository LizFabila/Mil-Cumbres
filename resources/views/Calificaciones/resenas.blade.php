{{-- Enlace público para reseñar (el que va en el código QR).
     Muestra solo las reservaciones de la persona que está en sesión.
     Tablas: solicitudes, asigna_experiencia, experiencias, calificaciones --}}

@extends('layouts.app')

@section('titulo', 'Reseñas de tus experiencias')

@section('descripcion', 'Deja tu reseña de las experiencias que ya viviste con Mil Cumbres.')

@push('estilos')
    <link rel="stylesheet" href="{{ \App\Support\Temas::hoja('calificaciones-milcumbres.css') }}">
@endpush

@section('contenido')
<div class="mc-cal">

    <section class="mc-cal-encabezado">
        <div class="mc-cal-contenedor">
            <nav class="mc-cal-migas" aria-label="Migas de pan">
                <a href="{{ route('solicitudes.index') }}">Mis solicitudes</a>
                <span aria-hidden="true">/</span>
                <span>Reseñas</span>
            </nav>

            <span class="mc-cal-eyebrow">TU OPINIÓN</span>
            <h1>
                Deja tu
                <em>reseña</em>
            </h1>
            <p>
                Cuéntanos cómo te fue en cualquier experiencia de Mil Cumbres.
                Si reservaste una y ya pasó su fecha, también la verás aquí.
            </p>
        </div>
    </section>

    <section class="mc-cal-cuerpo">
        <div class="mc-cal-contenedor">

            @if (session('ok'))
                <div class="aviso aviso--info" role="status"><strong>{{ session('ok') }}</strong></div>
            @endif

            <div class="mc-cal-invita">
                <div>
                    <strong>Escribe una reseña</strong>
                    <p>No necesitas una reservación. Elige la experiencia y cuéntanos tu opinión.</p>
                </div>
                <a class="mc-cal-invita__boton" href="{{ route('resenas.nueva') }}">
                    Escribir reseña
                    <span aria-hidden="true">↗</span>
                </a>
            </div>

            @if ($porCalificar->isNotEmpty())
                <h2 class="mc-res-titulo">Por reseñar</h2>
                <div class="mc-cal-invita-lista">
                    @foreach ($porCalificar as $item)
                        <div class="mc-cal-invita">
                            <div>
                                <strong>¿Cómo te fue en {{ $item['experiencia']->nombre }}?</strong>
                                <p>
                                    La viviste el {{ $item['asignacion']->fechaExperiencia()->translatedFormat('j \d\e F \d\e Y') }}.
                                    Puedes dejar tu reseña hasta el {{ $item['asignacion']->limiteParaCalificar()->translatedFormat('j \d\e F') }}.
                                </p>
                            </div>
                            <a class="mc-cal-invita__boton"
                               href="{{ route('calificaciones.create', $item['asignacion']->id_asigna_exp) }}">
                                Escribir reseña
                                <span aria-hidden="true">↗</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($hechas->isNotEmpty())
                <h2 class="mc-res-titulo">Ya reseñadas</h2>
                <div class="mc-cal-invita-lista">
                    @foreach ($hechas as $item)
                        <div class="mc-cal-hecha">
                            <span class="mc-cal-hecha__estrellas" aria-label="{{ $item['calificacion']->estrellas }} de 5 estrellas">
                                @for ($i = 1; $i <= 5; $i++)<span @class(['vacia' => $i > $item['calificacion']->estrellas])>★</span>@endfor
                            </span>
                            <span>
                                Reseñaste <strong>{{ $item['experiencia']->nombre }}</strong>. ¡Gracias!
                            </span>
                            @if ($item['calificacion']->esEditable())
                                <a href="{{ route('calificaciones.create', $item['asignacion']->id_asigna_exp) }}">Editar</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($proximas->isNotEmpty())
                <h2 class="mc-res-titulo">Próximas</h2>
                <div class="mc-cal-invita-lista">
                    @foreach ($proximas as $item)
                        <div class="mc-cal-hecha mc-cal-hecha--proxima">
                            <span>
                                Podrás reseñar <strong>{{ $item['experiencia']->nombre }}</strong>
                                a partir del {{ $item['asignacion']->fechaExperiencia()->translatedFormat('j \d\e F') }}, después de vivirla.
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($enEspera->isNotEmpty())
                <h2 class="mc-res-titulo">En confirmación</h2>
                <div class="mc-cal-invita-lista">
                    @foreach ($enEspera as $item)
                        <div class="mc-cal-hecha mc-cal-hecha--proxima">
                            <span>
                                <strong>{{ $item['experiencia']->nombre }}</strong>: tu reservación aún se está confirmando.
                                Podrás reseñarla cuando Mil Cumbres confirme que la experiencia se realizó.
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($porCalificar->isEmpty() && $hechas->isEmpty() && $proximas->isEmpty() && $enEspera->isEmpty())
                <div class="mc-cal-invita">
                    <div>
                        <strong>Todavía no tienes experiencias para reseñar</strong>
                        <p>
                            Cuando vivas una experiencia con Mil Cumbres, aparecerá aquí.
                        </p>
                    </div>
                    <a class="mc-cal-invita__boton" href="{{ route('experiencias.index') }}">
                        Ver experiencias
                        <span aria-hidden="true">↗</span>
                    </a>
                </div>
            @endif

        </div>
    </section>

</div>
@endsection
