// Inicio · Servicios: al tocar una tarjeta, esta se desliza a la izquierda y aparece su
// información a la derecha. Solo una tarjeta queda abierta a la vez.
// Teclado: Enter o Espacio abren; Escape o «Volver» cierran y devuelven el foco.
(function () {
    const tarjetas = Array.from(document.querySelectorAll('[data-servicio]'));
    if (!tarjetas.length) return;

    function partes(tarjeta) {
        return {
            boton: tarjeta.querySelector('.ini2-servicio__tarjeta'),
            info: tarjeta.querySelector('.ini2-servicio__info'),
            titulo: tarjeta.querySelector('.ini2-servicio__nombre'),
        };
    }

    // Lo que está fuera de pantalla no se puede enfocar ni leer como botón (atributo inert).
    function cerrar(tarjeta, devolverFoco) {
        const { boton, info } = partes(tarjeta);
        tarjeta.classList.remove('is-abierta');
        boton.setAttribute('aria-expanded', 'false');
        boton.inert = false;
        info.inert = true;
        if (devolverFoco) boton.focus({ preventScroll: true });
    }

    function abrir(tarjeta) {
        tarjetas.forEach(function (otra) {
            if (otra !== tarjeta) cerrar(otra, false);
        });

        const { boton, info, titulo } = partes(tarjeta);
        tarjeta.classList.add('is-abierta');
        boton.setAttribute('aria-expanded', 'true');
        boton.inert = true;
        info.inert = false;
        // preventScroll evita que el contenedor con overflow oculto se desplace antes de la animación.
        titulo.focus({ preventScroll: true });
    }

    tarjetas.forEach(function (tarjeta) {
        const { boton, info } = partes(tarjeta);
        info.inert = true;

        boton.addEventListener('click', function () {
            abrir(tarjeta);
        });

        tarjeta.querySelector('[data-servicio-volver]').addEventListener('click', function () {
            cerrar(tarjeta, true);
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        const abierta = tarjetas.find(function (t) { return t.classList.contains('is-abierta'); });
        if (abierta) cerrar(abierta, true);
    });
})();
