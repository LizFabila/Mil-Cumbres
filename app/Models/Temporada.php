<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/** Texto del riel de temporadas (tabla temporadas). Solo se muestran los activos, en orden. */
class Temporada extends Model
{
    protected $table = 'temporadas';
    protected $primaryKey = 'id_temporada';

    protected $fillable = ['texto', 'activa', 'orden'];

    protected function casts(): array
    {
        return ['activa' => 'boolean'];
    }

    /**
     * Textos activos, en el orden en que se muestran. Si la tabla aún no existe
     * (falta correr la migración), regresa una colección vacía y el riel no aparece.
     */
    public static function activos(): Collection
    {
        try {
            return static::query()
                ->where('activa', true)
                ->orderBy('orden')
                ->orderBy('id_temporada')
                ->pluck('texto');
        } catch (QueryException) {
            return collect();
        }
    }
}
