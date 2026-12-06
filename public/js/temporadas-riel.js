// Riel de temporadas: se queda pegado debajo de la barra superior y ajusta la velocidad del texto
// para que avance a 60 px por segundo, sin importar cuánto texto haya. Si el script no carga, la
// animación usa 60 s por vuelta y la franja no se pega (sigue la posición normal de la página).
(function () {
    var VELOCIDAD = 60; // píxeles por segundo

    function cabecera() {
        return document.getElementById('mc-hub');
    }

    function ajustar(riel) {
        var barra = cabecera();
        riel.style.setProperty('--temporadas-top', (barra ? barra.offsetHeight : 0) + 'px');

        var grupo = riel.querySelector('.temporadas-riel__grupo');
        if (!grupo) return;

        var ancho = grupo.getBoundingClientRect().width;
        if (ancho > 0) {
            riel.style.setProperty('--temporadas-duracion', (ancho / VELOCIDAD).toFixed(1) + 's');
        }
    }

    function ajustarTodos() {
        document.querySelectorAll('[data-temporadas-riel]').forEach(ajustar);
    }

    function iniciar() {
        ajustarTodos();
        window.addEventListener('resize', ajustarTodos);
        window.addEventListener('load', ajustarTodos); // las fuentes pueden cambiar el ancho del texto

        var barra = cabecera();
        if (barra && 'ResizeObserver' in window) {
            new ResizeObserver(ajustarTodos).observe(barra);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
})();
