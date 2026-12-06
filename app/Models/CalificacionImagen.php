<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Foto que el cliente adjunta a su reseña (hasta 15 por reseña). */
class CalificacionImagen extends Model
{
    use SoftDeletes;

    protected $table = 'calificacion_imagenes';
    protected $primaryKey = 'id_calificacion_imagen';

    protected $fillable = ['id_calificacion', 'ruta'];

    public function calificacion(): BelongsTo
    {
        return $this->belongsTo(Calificacion::class, 'id_calificacion', 'id_calificacion');
    }
}
