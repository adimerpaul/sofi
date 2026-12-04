<?php

namespace App\Http\Controllers;

use App\Models\PoligonoPadre;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Poligonos padre del Mapa de clientes: los botones de capa (5, 4, 3...).
 */
class PoligonoPadreController extends Controller
{
    public function index()
    {
        return PoligonoPadre::withCount('poligonos')->orderBy('orden')->orderBy('id')->get();
    }

    public function store(Request $request)
    {
        $padre = PoligonoPadre::create($this->validar($request));
        return response()->json($padre, 201);
    }

    public function update(Request $request, $id)
    {
        $padre = PoligonoPadre::findOrFail($id);
        $padre->update($this->validar($request));
        return $padre;
    }

    // Borra el padre con todos sus poligonos hijos.
    public function destroy($id)
    {
        $padre = PoligonoPadre::findOrFail($id);
        DB::transaction(function () use ($padre) {
            $padre->poligonos()->delete();
            $padre->delete();
        });
        return response()->json(['ok' => true]);
    }

    private function validar(Request $request)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:50',
            'color' => 'required|string|max:30',
            'orden' => 'nullable|integer|min:0',
        ]);
        $datos['nombre'] = mb_strtoupper(trim($datos['nombre']));
        $datos['orden'] = $datos['orden'] ?? 0;
        return $datos;
    }
}
