<?php

/*
|--------------------------------------------------------------------------
| Tarjetas de «Servicios» de la página de inicio
|--------------------------------------------------------------------------
| Textos e imágenes iniciales. El orden de este arreglo es el orden en que
| aparecen en la página.
|
| - 'imagen': foto por defecto. Si el administrador sube otra desde el panel
|   («Servicios de inicio»), esa tiene prioridad.
| - 'color': naranja, azul o verde (define el borde de la tarjeta).
| - 'destino': nombre de una ruta. Si existe, la tarjeta es un enlace directo
|   y no se despliega (Experiencias va al catálogo).
|
| La migración 2026_12_05_000000 copia estos datos a la tabla servicios_inicio.
*/

return [
    'experiencias' => [
        'nombre' => 'Experiencias',
        'texto' => 'Vivencias que trascienden en la vida. Diseñamos experiencias que reconectan con la esencia de ser, la comunidad y la naturaleza, despertando conciencia y dejando impacto en los viajeros y en el territorio.',
        'detalle' => 'Senderismo, avistamiento de luciérnagas, mariposa monarca, observación de aves, recolección de hongos silvestres, baño de bosque, meditación y campamentos.',
        'imagen' => 'img/hero-experiencias/sec-08.jpg',
        'color' => 'naranja',
        'destino' => 'experiencias.index',
    ],
    'transformacion' => [
        'nombre' => 'Transformación organizacional',
        'texto' => 'Programas empresariales en entornos naturales que fortalecen equipos, inspiran propósito y promueven el liderazgo regenerativo.',
        'detalle' => 'La naturaleza se convierte en espacio de creatividad, innovación y alta conexión. A través de dinámicas y herramientas de impacto, cultivamos bienestar, cohesión y sentido compartido para potenciar la alineación de equipos, la colaboración y la productividad.',
        'imagen' => 'img/hero-experiencias/sec-13.jpg',
        'color' => 'azul',
        'destino' => null,
    ],
    'terapia' => [
        'nombre' => 'Terapia de naturaleza',
        'texto' => 'Espacios seguros donde las personas pueden conectarse de manera sana y recíproca con la naturaleza a través de los sentidos.',
        'detalle' => 'Ideal para personas y organizaciones que buscan bienestar consciente y armonía. La naturaleza nos guía en procesos de reconexión y transformación personal y colectiva.',
        'imagen' => 'img/hero-experiencias/sec-09.jpg',
        'color' => 'naranja',
        'destino' => null,
    ],
    'pedagogia' => [
        'nombre' => 'Pedagogía de naturaleza',
        'texto' => 'Metodologías vivenciales para escuelas, que integran ciencia, arte y juego en el aprendizaje al aire libre.',
        'detalle' => 'Fomentamos la educación ambiental conectando experiencias recreativas con proyectos de regeneración, inspirando una nueva forma de aprender y convivir con la naturaleza.',
        'imagen' => 'img/hero-experiencias/sec-10.jpg',
        'color' => 'naranja',
        'destino' => null,
    ],
    'proyectos' => [
        'nombre' => 'Proyectos',
        'texto' => 'Consultoría y acciones colectivas que regeneran ecosistemas y fortalecen comunidades.',
        'detalle' => 'Contribuimos a la naturaleza a través de todas nuestras experiencias, impulsando un modelo integral que crea las condiciones fértiles para que la vida prospere.',
        'imagen' => 'img/hero-experiencias/sec-11.jpg',
        'color' => 'azul',
        'destino' => null,
    ],
];
