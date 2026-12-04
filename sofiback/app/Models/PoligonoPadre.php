<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Poligono padre del Mapa de clientes: la capa que se elige con los botones
 * del mapa (5, 4, 3...). Agrupa poligonos hijos.
 */
class PoligonoPadre extends Model
{
    protected $table = 'poligono_padres';

    protected $fillable = ['nombre', 'color', 'orden'];

    protected $casts = ['orden' => 'integer'];

    public function poligonos()
    {
        return $this->hasMany(Poligono::class, 'padre_id');
    }
}
