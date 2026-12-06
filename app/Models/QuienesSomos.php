<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/** Texto de las tarjetas «¿Quiénes somos?» del inicio: «mision» y «valores». */
class QuienesSomos extends Model
{
    protected $table = 'quienes_somos';
    protected $primaryKey = 'id_quienes_somos';

    protected $fillable = ['clave', 'texto'];

    /** Títulos fijos: el administrador no los puede cambiar. */
    public const TITULOS = [
        'mision' => 'Dirección de viaje',
        'valores' => 'Valores',
    ];

    /** Textos iniciales, mientras el administrador no guarde los suyos. */
    public const PREDETERMINADOS = [
        'mision' => 'Conectar a las personas con el territorio a través de experiencias auténticas que cuidan la naturaleza y benefician a la comunidad.',
        'valores' => "Respeto a la naturaleza\nComunidad local\nExperiencias auténticas\nAtención en cada detalle",
    ];

    /** Las dos tarjetas, por clave. Si la tabla no existe todavía, usa los textos iniciales. */
    public static function porClave(): Collection
    {
        try {
            $guardados = static::query()->get()->keyBy('clave');
        } catch (QueryException) {
            $guardados = collect();
        }

        return collect(self::PREDETERMINADOS)->map(fn ($texto, $clave) => $guardados->get($clave)
            ?? new static(['clave' => $clave, 'texto' => $texto]));
    }

    /** Una línea por valor, sin líneas vacías. */
    public function lineas(): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->texto)),
            fn ($l) => $l !== ''
        ));
    }
}
