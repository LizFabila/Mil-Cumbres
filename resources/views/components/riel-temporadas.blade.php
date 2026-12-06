{{-- Riel de temporadas: textos que corren de derecha a izquierda debajo de la barra superior.
     Los escribe el administrador en Admin › Temporadas (tabla temporadas). Solo muestra texto. --}}
@props(['textos' => collect()])

@if ($textos->isNotEmpty())
    <div class="temporadas-riel" data-temporadas-riel role="region" aria-label="Temporadas">
        <div class="temporadas-riel__ventana">
            <div class="temporadas-riel__pista">
                {{-- Dos grupos iguales: al desplazarse la mitad, el texto vuelve a empezar sin corte.
                     Cada grupo repite los textos varias veces para cubrir pantallas anchas. --}}
                @foreach ([false, true] as $duplicado)
                    <div class="temporadas-riel__grupo" @if ($duplicado) aria-hidden="true" @endif>
                        @for ($vuelta = 0; $vuelta < 8; $vuelta++)
                            @foreach ($textos as $texto)
                                <span class="temporadas-riel__item">{{ $texto }}</span>
                            @endforeach
                        @endfor
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
