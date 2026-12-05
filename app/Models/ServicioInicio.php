<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/** Tarjeta de «Servicios» de la página de inicio (una fila por servicio). */
class ServicioInicio extends Model
{
    protected $table = 'servicios_inicio';
    protected $primaryKey = 'id_servicio_inicio';

    protected $fillable = ['clave', 'orden', 'nombre', 'texto', 'detalle', 'imagen'];

    /**
     * Servicios en el orden de la página. Si la tabla todavía no existe o está vacía
     * (falta correr la migración), usa los textos de config/servicios_inicio.php.
     */
    public static function ordenados(): Collection
    {
        try {
            $filas = static::query()->orderBy('orden')->get();
        } catch (QueryException) {
            $filas = collect();
        }

        if ($filas->isEmpty()) {
            $filas = collect(config('servicios_inicio'))
                ->map(fn ($s, $clave) => new static([
                    'clave' => $clave,
                    'nombre' => $s['nombre'],
                    'texto' => $s['texto'],
                    'detalle' => $s['detalle'],
                ]))
                ->values();
        }

        return $filas;
    }

    /** Foto subida desde el panel, o la foto por defecto de la configuración. */
    protected function urlImagen(): Attribute
    {
        return Attribute::get(function () {
            if ($this->imagen) {
                return asset('storage/'.$this->imagen);
            }

            return asset(config("servicios_inicio.{$this->clave}.imagen"));
        });
    }

    /** URL a la que lleva la tarjeta, si es un enlace directo (Experiencias); si no, null. */
    protected function urlDestino(): Attribute
    {
        return Attribute::get(function () {
            $ruta = config("servicios_inicio.{$this->clave}.destino");

            return $ruta ? route($ruta) : null;
        });
    }

    /** Clase de color de la tarjeta: naranja, azul o verde. */
    protected function color(): Attribute
    {
        return Attribute::get(fn () => config("servicios_inicio.{$this->clave}.color", 'naranja'));
    }
}
