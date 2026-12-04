<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * El nombre que tenia un camion en una fecha.
 *
 * Al renombrar un camion "desde una fecha" (pantalla de camiones) lo anterior
 * queda con el nombre viejo: los pedidos del 02 siguen como "A4 LUIS" aunque
 * hoy el camion y su caminero digan "A4 NELSON". Quien busca por el camion del
 * usuario en un dia pasado tiene que preguntar con el nombre de ese dia; la
 * bitacora camion_cambios dice cual era.
 */
class NombreCamion
{
    public static function enFecha($placa, $fecha)
    {
        $placa = trim((string) $placa);
        $fecha = substr((string) $fecha, 0, 10);
        if ($placa === '' || !strtotime($fecha)) {
            return $placa;
        }

        // Hacia atras, cambio por cambio: A -> B desde el 04 y B -> C desde el
        // 10 hacen que el 02 sea A. El tope evita un ciclo (A -> B -> A).
        for ($i = 0; $i < 10; $i++) {
            $cambio = DB::table('camion_cambios')
                ->whereRaw('TRIM(placa_nueva) = ?', [$placa])
                ->whereNotNull('desde')
                ->where('desde', '>', $fecha)
                ->orderByDesc('id')
                ->first(['placa_anterior']);
            if (!$cambio) {
                break;
            }
            $placa = trim($cambio->placa_anterior);
        }

        return $placa;
    }
}
