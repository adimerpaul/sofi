<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Catalogo de camiones (tabla vehiculo) y su cambio de nombre.
 *
 * El camion no tiene llave: su nombre ("A4 LUIS") se copia como texto en el
 * usuario caminero (personal.placa), en cada pedido, comprobante, entrega,
 * numero de salida, cierre de cobranza... y todo se cruza por ese texto.
 * Por eso cambiarle el nombre solo en vehiculo deja al caminero sin sus
 * pedidos del dia. Renombrar reescribe el texto en todas esas tablas, en una
 * sola transaccion, desde la fecha que se elija: lo anterior queda con el
 * nombre que tenia (quien manejaba ese dia), o se renombra todo el historial.
 */
class CamionController extends Controller
{
    /**
     * Tablas que guardan el nombre del camion: columna de la placa y las
     * fechas que deciden si la fila entra en el cambio (basta con una >= desde,
     * asi un pedido tomado ayer para entregar hoy tambien cambia).
     */
    const TABLAS = [
        'tbpedidos' => ['placa', ['fecha', 'fecha_entrega']],
        'pedidos' => ['placa', ['fecha']],
        'facturas' => ['placa', ['fecha', 'fecha_entrega']],
        'entregas' => ['placa', ['fecha', 'fechaEntreg']],
        'prestamos' => ['placa', ['fecha']],
        'tbctascobrar' => ['placa', ['fechaof', 'FechaEntreg']],
        'carga_verificaciones' => ['placa', ['fecha']],
        'cobranza_verificaciones' => ['placa', ['fecha']],
        'cobranza_cierres' => ['placa', ['fecha']],
        'camion_numeros' => ['placa', ['fecha']],
        'encuestas' => ['usuario_placa', ['encuesta_date']],
    ];

    public function __construct()
    {
        // Lo administra quien administra usuarios (ahi se asigna el camion).
        $this->middleware('permission:usuario');
    }

    /** Camiones con sus camineros y cuantos pedidos llevan en total. */
    public function index()
    {
        $usuarios = DB::table('personal')
            ->whereRaw("TRIM(COALESCE(placa, '')) <> ''")
            ->get(['CodAut', 'ci', 'Nombre1', 'App1', 'placa'])
            ->groupBy(function ($u) { return trim($u->placa); });

        $pedidos = DB::table('tbpedidos')
            ->whereNull('deleted_at')
            ->whereRaw("TRIM(COALESCE(placa, '')) <> ''")
            ->groupBy(DB::raw('TRIM(placa)'))
            ->get([DB::raw('TRIM(placa) as placa'), DB::raw('COUNT(DISTINCT NroPed) as pedidos'), DB::raw('MAX(fecha) as ultimo')])
            ->keyBy('placa');

        return DB::table('vehiculo')->orderBy('placa')->get()
            ->filter(function ($v) { return trim((string) $v->placa) !== ''; })
            ->map(function ($v) use ($usuarios, $pedidos) {
                $placa = trim($v->placa);
                $p = $pedidos->get($placa);
                return [
                    'id' => $v->id,
                    'placa' => $placa,
                    'color' => trim((string) $v->color),
                    'colorStyle' => $v->colorStyle,
                    'hex' => $this->hex($v->colorStyle),
                    'usuarios' => collect($usuarios->get($placa, []))->map(function ($u) {
                        return ['CodAut' => $u->CodAut, 'ci' => trim($u->ci), 'nombre' => trim(trim($u->Nombre1) . ' ' . trim($u->App1))];
                    })->values(),
                    'pedidos' => $p ? (int) $p->pedidos : 0,
                    'ultimo' => $p ? substr($p->ultimo, 0, 10) : null,
                ];
            })->values();
    }

    /** Camion nuevo en el catalogo (sin tocar nada mas). */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'placa' => 'required|string|max:50',
            'hex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $placa = $this->normalizar($datos['placa']);
        if ($placa === '') {
            return response()->json(['message' => 'Escribí el nombre del camión'], 422);
        }
        if ($this->existe($placa)) {
            return response()->json(['message' => "Ya existe un camión \"$placa\""], 422);
        }

        $id = DB::table('vehiculo')->insertGetId([
            'placa' => $placa,
            'color' => '',
            'colorStyle' => !empty($datos['hex']) ? 'background-color: ' . strtoupper($datos['hex']) . ';' : '',
        ]);

        return response()->json(['id' => $id, 'placa' => $placa]);
    }

    /** Solo el color: el nombre se cambia con renombrar. */
    public function update(Request $request, $id)
    {
        $datos = $request->validate([
            'hex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $vehiculo = DB::table('vehiculo')->where('id', $id)->first();
        abort_unless($vehiculo, 404, 'Ese camión no existe');

        DB::table('vehiculo')->where('id', $id)->update([
            'colorStyle' => !empty($datos['hex']) ? 'background-color: ' . strtoupper($datos['hex']) . ';' : '',
        ]);

        return response()->json(['ok' => true]);
    }

    /**
     * Cambia el nombre del camion. Sin confirmar solo devuelve cuantas filas
     * tocaria en cada tabla (vista previa); con confirmar=true lo aplica todo
     * o nada y deja el registro en camion_cambios.
     */
    public function renombrar(Request $request, $id)
    {
        $datos = $request->validate([
            'placa' => 'required|string|max:50',
            // Vacio = todo el historial.
            'desde' => 'nullable|date',
            'confirmar' => 'nullable|boolean',
        ]);
        $vehiculo = DB::table('vehiculo')->where('id', $id)->first();
        abort_unless($vehiculo, 404, 'Ese camión no existe');

        $vieja = trim((string) $vehiculo->placa);
        $nueva = $this->normalizar($datos['placa']);
        $desde = !empty($datos['desde']) ? substr($datos['desde'], 0, 10) : null;

        if ($nueva === '') {
            return response()->json(['message' => 'Escribí el nuevo nombre'], 422);
        }
        if ($vieja === '') {
            return response()->json(['message' => 'Ese camión no tiene nombre para cambiar'], 422);
        }
        if ($nueva === $vieja) {
            return response()->json(['message' => 'El nombre es el mismo'], 422);
        }
        // Con dos camiones del mismo nombre ya no se sabria que pedido va en
        // cual (y numeros/cierres del dia chocarian), asi que no se juntan.
        if ($this->existe($nueva, $id)) {
            return response()->json(['message' => "Ya existe otro camión \"$nueva\""], 422);
        }
        if (strcasecmp($nueva, $vieja) !== 0) {
            $usada = $this->contar($nueva, $desde);
            if (array_sum($usada) > 0) {
                return response()->json([
                    'message' => "\"$nueva\" ya aparece en registros desde esa fecha; no se puede mezclar con \"$vieja\"",
                    'filas' => $usada,
                ], 422);
            }
        }

        $filas = $this->contar($vieja, $desde);
        $usuarios = DB::table('personal')->whereRaw('TRIM(placa) = ?', [$vieja])
            ->get(['CodAut', 'Nombre1', 'App1'])
            ->map(function ($u) { return trim(trim($u->Nombre1) . ' ' . trim($u->App1)); })->values();

        if (!$request->boolean('confirmar')) {
            return response()->json([
                'previa' => true,
                'anterior' => $vieja,
                'nueva' => $nueva,
                'desde' => $desde,
                'filas' => $filas,
                'usuarios' => $usuarios,
            ]);
        }

        $hechas = DB::transaction(function () use ($id, $vieja, $nueva, $desde, $request) {
            // Bloquea el camion: dos renombres a la vez no se pisan.
            DB::table('vehiculo')->where('id', $id)->lockForUpdate()->first();

            $hechas = ['vehiculo' => DB::table('vehiculo')->where('id', $id)->update(['placa' => $nueva])];
            // El caminero ve su camion por personal.placa: cambia siempre.
            $hechas['personal'] = DB::table('personal')->whereRaw('TRIM(placa) = ?', [$vieja])->update(['placa' => $nueva]);

            foreach (self::TABLAS as $tabla => [$columna, $fechas]) {
                $hechas[$tabla] = $this->filas($tabla, $columna, $fechas, $vieja, $desde)->update([$columna => $nueva]);
            }

            $usuario = $request->user();
            DB::table('camion_cambios')->insert([
                'placa_anterior' => $vieja,
                'placa_nueva' => $nueva,
                'desde' => $desde,
                'filas' => json_encode($hechas),
                'user_id' => optional($usuario)->CodAut,
                'usuario' => $usuario ? trim(trim($usuario->Nombre1) . ' ' . trim($usuario->App1)) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $hechas;
        });

        return response()->json([
            'previa' => false,
            'anterior' => $vieja,
            'nueva' => $nueva,
            'desde' => $desde,
            'filas' => $hechas,
        ]);
    }

    /** Ultimos cambios de nombre, para la pantalla. */
    public function cambios()
    {
        return DB::table('camion_cambios')->orderByDesc('id')->limit(50)->get()
            ->map(function ($c) {
                $c->filas = json_decode($c->filas, true) ?: [];
                return $c;
            });
    }

    /** Cuantas filas de cada tabla llevan esa placa desde la fecha. */
    private function contar($placa, $desde)
    {
        $filas = [];
        foreach (self::TABLAS as $tabla => [$columna, $fechas]) {
            $filas[$tabla] = $this->filas($tabla, $columna, $fechas, $placa, $desde)->count();
        }
        return $filas;
    }

    private function filas($tabla, $columna, $fechas, $placa, $desde)
    {
        $query = DB::table($tabla)->whereRaw("TRIM($columna) = ?", [$placa]);
        if ($desde) {
            $query->where(function ($q) use ($fechas, $desde) {
                foreach ($fechas as $fecha) {
                    $q->orWhere($fecha, '>=', $desde);
                }
            });
        }
        return $query;
    }

    private function existe($placa, $exceptoId = null)
    {
        return DB::table('vehiculo')
            ->whereRaw('TRIM(placa) = ?', [$placa])
            ->when($exceptoId, function ($q) use ($exceptoId) { $q->where('id', '<>', $exceptoId); })
            ->exists();
    }

    /** Mayusculas y un solo espacio, como estan escritos los demas. */
    private function normalizar($placa)
    {
        return mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) $placa)));
    }

    private function hex($colorStyle)
    {
        preg_match('/#[0-9a-f]{6}/i', (string) $colorStyle, $m);
        return $m[0] ?? null;
    }
}
