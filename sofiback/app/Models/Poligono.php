<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Poligono hijo de zona del Mapa de clientes (NORTE, SUD...), dentro de un
 * PoligonoPadre (capa 5, 4, 3...). coordenadas = anillo GeoJSON [[lng, lat], ...].
 */
class Poligono extends Model
{
    protected $table = 'poligonos';

    protected $fillable = ['padre_id', 'nombre', 'color', 'orden', 'coordenadas'];

    protected $casts = [
        'padre_id' => 'integer',
        'orden' => 'integer',
        'coordenadas' => 'array',
    ];

    public function padre()
    {
        return $this->belongsTo(PoligonoPadre::class, 'padre_id');
    }
}
