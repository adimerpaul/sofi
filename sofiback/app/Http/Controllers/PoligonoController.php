<?php

namespace App\Http\Controllers;

use App\Models\Poligono;
use Illuminate\Http\Request;

/**
 * Poligonos hijos de zonas del Mapa de clientes; cada uno pertenece a un
 * poligono padre (los botones 5, 4, 3...).
 */
class PoligonoController extends Controller
{
    public function index()
    {
        return Poligono::orderBy('padre_id')->orderBy('orden')->orderBy('id')->get();
    }

    public function store(Request $request)
    {
        $poligono = Poligono::create($this->validar($request));
        return response()->json($poligono, 201);
    }

    public function update(Request $request, $id)
    {
        $poligono = Poligono::findOrFail($id);
        $poligono->update($this->validar($request));
        return $poligono;
    }

    public function destroy($id)
    {
        Poligono::findOrFail($id)->delete();
        return response()->json(['ok' => true]);
    }

    private function validar(Request $request)
    {
        $datos = $request->validate([
            'padre_id' => 'required|integer|exists:poligono_padres,id',
            'nombre' => 'required|string|max:100',
            'color' => 'required|string|max:30',
            'orden' => 'nullable|integer|min:0',
            'coordenadas' => 'required|array|min:3',
            'coordenadas.*' => 'required|array|size:2',
            'coordenadas.*.*' => 'required|numeric',
        ], [
            'coordenadas.min' => 'El polígono necesita al menos 3 puntos.',
        ]);
        $datos['nombre'] = mb_strtoupper(trim($datos['nombre']));
        $datos['orden'] = $datos['orden'] ?? 0;
        // Anillo GeoJSON cerrado: el ultimo punto repite al primero.
        $puntos = array_map(function ($p) {
            return [(float) $p[0], (float) $p[1]];
        }, array_values($datos['coordenadas']));
        if ($puntos[0] !== end($puntos)) {
            $puntos[] = $puntos[0];
        }
        $datos['coordenadas'] = $puntos;
        return $datos;
    }
}
