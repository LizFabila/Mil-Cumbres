<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/**
 * Contenido editable del inicio: fotos de la galería, tarjetas de guías y del equipo,
 * y logos de clientes y aliados. Una fila por elemento; «seccion» dice a cuál pertenece.
 *
 *  - titulo: nombre del guía, rol del equipo, nombre del colaborador o descripción de la foto.
 *  - texto:  resumen de la tarjeta (guías y equipo).
 *  - imagen: ruta en public/ (img/…, fotos originales) o en storage/app/public (subidas desde el panel).
 */
class ContenidoInicio extends Model
{
    protected $table = 'contenido_inicio';
    protected $primaryKey = 'id_contenido_inicio';

    protected $fillable = ['seccion', 'titulo', 'texto', 'imagen', 'orden'];

    /** Secciones y cómo se llaman en el panel. */
    public const SECCIONES = [
        'galeria' => 'Galería',
        'guias' => 'Guías turísticas',
        'equipo' => 'Equipo',
        'clientes' => 'Nuestros clientes',
        'aliados' => 'Nuestros aliados',
    ];

    /** Contenido inicial (el que estaba fijo en la vista). La migración lo copia a la tabla. */
    public static function predeterminados(): array
    {
        $resumenGuia = 'Resumen del guía: experiencia, recorridos que acompaña y lo que más disfruta compartir del territorio.';

        return [
            'galeria' => [
                ['Observación de aves en el bosque', null, 'img/galeria/g1.jpg'],
                ['Una pausa entre senderos', null, 'img/galeria/g2.jpg'],
                ['Viajero, con la camiseta de Mil Cumbres', null, 'img/galeria/g3.jpg'],
                ['Explicación del paisaje en campo', null, 'img/galeria/g4.jpg'],
                ['Un día de río', null, 'img/galeria/g5.jpg'],
                ['Frutos del bosque', null, 'img/galeria/g6.jpg'],
                ['Flores silvestres del bosque', null, 'img/galeria/g7.jpg'],
                ['Registro de lo que encontramos', null, 'img/galeria/g8.jpg'],
                ['Observación de cerca', null, 'img/galeria/g9.jpg'],
            ],
            'guias' => [
                ['Guía 1', $resumenGuia, null],
                ['Guía 2', $resumenGuia, null],
                ['Guía 3', $resumenGuia, null],
                ['Guía 4', $resumenGuia, null],
            ],
            'equipo' => [
                ['Guías naturalistas', 'Acompañan los recorridos, enseñan a observar la fauna y la flora, y cuidan al grupo en el sendero.', 'img/equipo/guia.jpg'],
                ['Anfitriones', 'Reciben a cada visitante y procuran que su experiencia sea cómoda y memorable.', 'img/equipo/anfitrion.jpg'],
                ['Coordinación', 'Organizan horarios, cupos y detalles para que cada reservación salga como se planeó.', 'img/equipo/coordinacion.jpg'],
                ['Consultoría regenerativa', 'Acompañan a organizaciones y comunidades que quieren crecer con respeto al territorio.', 'img/equipo/consultoria.jpg'],
            ],
            // Empresas que contratan experiencias o programas
            'clientes' => [
                ['Holcim', null, 'img/colaboradores/holcim.png'],
                ['Takeda', null, 'img/colaboradores/takeda.png'],
                ['VTEX', null, 'img/colaboradores/vtex.png'],
                ['Traxion', null, 'img/colaboradores/traxion.png'],
                ['Mayer Brown', null, 'img/colaboradores/mayer-brown.png'],
                ['Heartland', null, 'img/colaboradores/heartland.png'],
                ['Paynet by Openpay', null, 'img/colaboradores/paynet.png'],
                ['Lincoln', null, 'img/colaboradores/lincoln.png'],
                ['Essity', null, 'img/colaboradores/essity.png'],
                ['Common', null, 'img/colaboradores/common.png'],
            ],
            // Fundaciones, organizaciones y aliados de conservación
            'aliados' => [
                ['FOCEN', null, 'img/colaboradores/focen.png'],
                ['National Geographic', null, 'img/colaboradores/nationalgeographic.png'],
                ['FMCN', null, 'img/colaboradores/fmcn.png'],
                ['Global Water Watch México', null, 'img/colaboradores/global-water-watch.png'],
                ['Fundación Azteca', null, 'img/colaboradores/fundacion-azteca.png'],
                ['Colaborador', null, 'img/colaboradores/emblema.png'],
            ],
        ];
    }

    /**
     * Elementos de una sección en orden. Si la tabla todavía no existe (falta la migración),
     * usa el contenido inicial para que el inicio no se rompa.
     */
    public static function de(string $seccion): Collection
    {
        try {
            return static::query()->where('seccion', $seccion)->orderBy('orden')->orderBy('id_contenido_inicio')->get();
        } catch (QueryException) {
            return collect(self::predeterminados()[$seccion] ?? [])
                ->map(fn ($f, $i) => new static(['seccion' => $seccion, 'titulo' => $f[0], 'texto' => $f[1], 'imagen' => $f[2], 'orden' => $i + 1]));
        }
    }

    /** ¿La imagen se subió desde el panel? (las originales viven en public/img). */
    public function imagenSubida(): bool
    {
        return $this->imagen && ! str_starts_with($this->imagen, 'img/');
    }

    /** URL pública de la imagen, o null si la tarjeta no tiene foto. */
    protected function urlImagen(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->imagen) {
                return null;
            }

            return $this->imagenSubida() ? asset('storage/'.$this->imagen) : asset($this->imagen);
        });
    }
}
