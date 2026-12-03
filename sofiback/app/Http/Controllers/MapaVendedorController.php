<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\MisVisita;
use App\Models\Pedido;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MapaVendedorController extends Controller{
    function mapaVendedor(Request $request){
        $fecha = $request->fecha;
        $tipo = $request->tipo;
        $pedidos = Pedido::whereDate('fecha', $fecha)
            ->select('NroPed', 'fecha', 'idCli', 'CIfunc', 'estado','fact','comentario','pago','tipo')
//            ->where('estado', 'ENVIADO')
            ->with(['cliente' => function ($query) {
                $query->select('Cod_Aut', 'Nombres', 'Direccion', 'Telf','zona', 'Latitud','longitud');
            }])
            ->with(['user' => function ($query) {
                $query->select('CodAut', 'Nombre1', 'App1','ci');
            }])
            ->groupBy('NroPed', 'fecha', 'idCli', 'CIfunc', 'estado','fact','comentario','pago','tipo')
            ->orderBy('NroPed')
            ->whereRaw('tipo like "%'.$tipo.'%"')
            ->get();
        $pedidosAll = Pedido::whereDate('fecha', $fecha)
            ->select('NroPed','cod_prod','precio','Cant','Canttxt','subtotal')
            ->with(['producto' => function ($query) {
                $query->select('cod_prod', 'Producto');
            }])
            ->whereRaw('tipo like "%'.$tipo.'%"')
            ->get();

        $resPedido=[];

        foreach ($pedidos as $p){
            $productos=$pedidosAll->where('NroPed',$p->NroPed);
            $resProducto=[];
            foreach ($productos as $pro){
                $resProducto[]=[
                    'Nroped'=>$pro->NroPed,
                    'cod_prod'=>$pro->cod_prod,
                    'producto'=>isset($pro->producto->Producto)?$pro->producto->Producto:'',
                    'precio'=>$pro->precio,
                    'Cant'=>$pro->Cant,
                    'Canttxt'=>$pro->Canttxt,
                    'subtotal'=>$pro->subtotal
                ];
            }
            $resPedido[]=[
                'pedido'=>$p,
                'productos'=>$productos
            ];
        }

        $users = [];

        foreach ($resPedido as $p) {
            // Verifica si el CodAut ya existe en el array $users
            if (!in_array($p['pedido']['CIfunc'], array_column($users, 'CodAut'))) {
                // Filtra los pedidos correspondientes a este usuario
                $pedidosAllUser = array_filter($resPedido, function ($pedido) use ($p) {
                    return $pedido['pedido']['CIfunc'] == $p['pedido']['CIfunc'];
                });

                // Estructura los datos correctamente en $users
                $users[] = [
                    'CodAut' => $p['pedido']['CIfunc'],
                    'nombreCompleto' => trim($p['pedido']['user']['Nombre1']) . ' ' . trim($p['pedido']['user']['App1']),
                    'pedidos' => [
                        'cantidad' => count($pedidosAllUser),
                        'enviados' => count(array_filter($pedidosAllUser, function ($pedido) {
                            return $pedido['pedido']['estado'] == 'ENVIADO';
                        })),
                        'creados' => count(array_filter($pedidosAllUser, function ($pedido) {
                            return $pedido['pedido']['estado'] == 'CREADO';
                        })),
                        'pedidos' => array_values($pedidosAllUser),
                    ]
                ];
            }
        }

        $data = [
//            'pedidos' => $resPedido,
            'users' => $users
        ];
        return $data;
    }
    /**
     * Rango de fechas del pedido (fechaInicio / fechaFin, o fecha para un solo
     * dia). Si vienen al reves se ordenan; sin fecha valida se toma hoy.
     */
    private function rangoFechas(Request $request)
    {
        $valida = function ($f) {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $f) ? $f : null;
        };
        $inicio = $valida($request->fechaInicio) ?: $valida($request->fecha) ?: date('Y-m-d');
        $fin = $valida($request->fechaFin) ?: $inicio;
        if ($fin < $inicio) [$inicio, $fin] = [$fin, $inicio];
        return [$inicio, $fin];
    }

    function mapaVendedorVisita(Request $request)
    {
        [$inicio, $fin] = $this->rangoFechas($request);
        if ((strtotime($fin) - strtotime($inicio)) / 86400 > 62) {
            return response()->json(['message' => 'El rango de fechas no puede pasar de 62 días'], 422);
        }

        // Vendedores que hicieron algún pedido o marcaron alguna visita, por dia
        // (aunque todas sean PARADO / NO PEDIDO). Un dia sin actividad del
        // vendedor no cuenta sus clientes de ruta como faltantes. El tipo de
        // producto no filtra aqui: se filtra en pantalla.
        $activos = [];
        $actividad = Pedido::whereDate('fecha', '>=', $inicio)->whereDate('fecha', '<=', $fin)
            ->selectRaw('DATE(fecha) as dia, CIfunc as uid')->distinct()->get()
            ->concat(MisVisita::whereDate('fecha', '>=', $inicio)->whereDate('fecha', '<=', $fin)
                ->selectRaw('DATE(fecha) as dia, personal_id as uid')->distinct()->get());
        foreach ($actividad as $a) {
            if ($a->uid) $activos[$a->dia][$a->uid] = true;
        }
        $idUserArray = $actividad->pluck('uid')->filter()->unique()->values()->toArray();

        $users = User::whereIn('CodAut', $idUserArray)
            ->select('CodAut', 'Nombre1', 'App1', 'ci')
            ->get();

        $ciUserArray = $users->pluck('ci')->toArray();

        $clientes = Cliente::whereIn('CiVend', $ciUserArray)
            ->select('Cod_Aut', 'Id', 'Nombres', 'Direccion', 'Telf', 'zona', 'Latitud', 'longitud', 'CiVend',
                'lu', 'ma', 'mi', 'ju', 'vi', 'sa', 'do')
            ->get();
        $clientesPorVendedor = $clientes->groupBy('CiVend');

        $clientesIdArray = $clientes->pluck('Cod_Aut')->toArray();

        // Última visita por cliente y dia
        $sub = MisVisita::selectRaw('MAX(id) as id')
            ->whereIn('cliente_id', $clientesIdArray)
            ->whereDate('fecha', '>=', $inicio)
            ->whereDate('fecha', '<=', $fin)
            ->groupBy('cliente_id', DB::raw('DATE(fecha)'));

        $misVisitas = MisVisita::whereIn('id', $sub)
            ->select('estado', 'cliente_id', 'hora', 'observacion', 'distancia', DB::raw('DATE(fecha) as dia'))
            ->get()
            ->keyBy(function ($v) {
                return $v->dia . '|' . $v->cliente_id;
            });

        // Tipo de producto de cada linea (Productos > Tipo); sin tipo asignado
        // se toma el del pedido (NORMAL = EMBUTIDO).
        $tipoLinea = "UPPER(TRIM(COALESCE(tp.nombre, CASE WHEN UPPER(TRIM(p.tipo)) = 'NORMAL' THEN 'EMBUTIDO' ELSE p.tipo END)))";

        // Pedidos por dia, cliente y tipo de producto: numeros, lineas, total y hora.
        $lineasTipo = DB::table('tbpedidos as p')
            ->leftJoin('tbproductos as pr', function ($join) {
                $join->on(DB::raw('TRIM(pr.cod_prod)'), '=', DB::raw('TRIM(p.cod_prod)'));
            })
            ->leftJoin('tipos_producto as tp', 'tp.id', '=', 'pr.tipo_producto_id')
            ->whereDate('p.fecha', '>=', $inicio)
            ->whereDate('p.fecha', '<=', $fin)
            ->whereNull('p.deleted_at')
            ->whereIn('p.idCli', $clientesIdArray ?: [0])
            // Agrupar por alias: con ONLY_FULL_GROUP_BY MySQL no reconoce la expresion repetida.
            ->groupBy('dia', 'p.idCli', 'tipo_producto')
            ->get([
                DB::raw('DATE(p.fecha) as dia'),
                'p.idCli',
                DB::raw("$tipoLinea as tipo_producto"),
                DB::raw('GROUP_CONCAT(DISTINCT p.NroPed ORDER BY p.NroPed) as nros'),
                DB::raw('COUNT(*) as lineas'),
                DB::raw('SUM(p.subtotal) as total'),
                DB::raw('MIN(p.hora) as hora'),
                DB::raw("MAX(UPPER(TRIM(p.horario)) = 'SE RECOGE') as se_recoge"),
            ]);

        $pedidosDia = [];
        foreach ($lineasTipo as $l) {
            $clave = $l->dia . '|' . $l->idCli;
            $p = $pedidosDia[$clave] ??(object) ['nros' => [], 'tipos' => [], 'lineas' => 0, 'total' => 0, 'hora' => null, 'se_recoge' => false];
            $p->se_recoge = $p->se_recoge || (int) $l->se_recoge === 1;
            $nros = explode(',', (string) $l->nros);
            $p->nros = array_unique(array_merge($p->nros, $nros));
            $p->tipos[$l->tipo_producto] = [
                'nros'   => implode(',', $nros),
                'lineas' => (int) $l->lineas,
                'total'  => round((float) $l->total, 2),
                'hora'   => $l->hora,
            ];
            $p->lineas += (int) $l->lineas;
            $p->total += (float) $l->total;
            $p->hora = $p->hora === null || ($l->hora !== null && $l->hora < $p->hora) ? $l->hora : $p->hora;
            $pedidosDia[$clave] = $p;
        }
        foreach ($pedidosDia as $p) {
            sort($p->nros);
        }

        $userRes = [];

        $diasCampos = ['do', 'lu', 'ma', 'mi', 'ju', 'vi', 'sa'];
        $diasNombres = ['do' => 'Do', 'lu' => 'Lu', 'ma' => 'Ma', 'mi' => 'Mi', 'ju' => 'Ju', 'vi' => 'Vi', 'sa' => 'Sa'];

        foreach ($users as $user) {
            // Una fila por cliente y dia del rango, solo los dias que el
            // vendedor trabajo.
            $clientesUserRes = [];
            for ($t = strtotime($inicio); $t <= strtotime($fin); $t = strtotime('+1 day', $t)) {
                $dia = date('Y-m-d', $t);
                if (!isset($activos[$dia][$user->CodAut])) continue;
                $campoDia = $diasCampos[date('w', $t)];

                foreach ($clientesPorVendedor->get($user->ci, []) as $cliente) {
                    $clave = $dia . '|' . $cliente->Cod_Aut;
                    $visita = $misVisitas[$clave] ?? null;
                    $pedido = $pedidosDia[$clave] ?? null;
                    // De la ruta del dia (dia marcado) o fuera de ruta: no le toca
                    // ese dia pero se lo visito o se le hizo pedido igual.
                    if ($cliente->$campoDia != 1 && !$visita && !$pedido) continue;
                    $estado = $visita ? $visita->estado : null;
                    // Pedido cargado sin visita marcada: cuenta como pedido.
                    if (!$estado && $pedido) $estado = 'PEDIDO';
                    $dias = [];
                    foreach ($diasNombres as $campo => $nombre) {
                        if ($cliente->$campo == 1) $dias[] = $nombre;
                    }
                    $clientesUserRes[] = [
                        'fecha' => $dia,
                        'Cod_Aut' => $cliente->Cod_Aut,
                        'Id' => trim((string) $cliente->Id),
                        'Nombres' => trim((string) $cliente->Nombres),
                        'Direccion' => trim((string) $cliente->Direccion),
                        'Telf' => trim((string) $cliente->Telf),
                        'zona' => trim((string) $cliente->zona),
                        'Latitud' => $cliente->Latitud,
                        'longitud' => $cliente->longitud,
                        'estado' => $estado,
                        // Un pedido con horario SE RECOGE no es fuera de ruta:
                        // el cliente pasa a recogerlo.
                        'en_ruta' => $cliente->$campoDia == 1 || ($pedido && $pedido->se_recoge),
                        'se_recoge' => $pedido ? $pedido->se_recoge : false,
                        'dias' => implode(' ', $dias),
                        'visita_hora' => $visita ? $visita->hora : null,
                        'visita_obs' => $visita ? trim((string) $visita->observacion) : null,
                        'visita_distancia' => $visita ? $visita->distancia : null,
                        'pedido_nros' => $pedido ? implode(',', $pedido->nros) : null,
                        'pedido_tipos' => $pedido ? implode(',', array_keys($pedido->tipos)) : null,
                        // Desglose por tipo de producto, para filtrar el mapa en pantalla.
                        'pedido_por_tipo' => $pedido ? $pedido->tipos : (object) [],
                        'pedido_lineas' => $pedido ? (int) $pedido->lineas : 0,
                        'pedido_total' => $pedido ? round((float) $pedido->total, 2) : 0,
                        'pedido_hora' => $pedido ? $pedido->hora : null,
                    ];
                }
            }

            $userRes[] = [
                'CodAut' => $user->CodAut,
                'nombreCompleto' => trim($user->Nombre1) . ' ' . trim($user->App1),
                'ci' => $user->ci,
                'clientes' => $clientesUserRes
            ];
        }

        return [
            'users' => $userRes,
            'tipos' => DB::table('tipos_producto')->orderBy('orden')->orderBy('nombre')->get(['nombre', 'color']),
        ];
    }

    /**
     * Registro de visitas del dia en Excel: cada marca de misvisitas por hora
     * (no solo la ultima por cliente), con "no visitado" cuando la marca se
     * hizo a mas de 100 m del cliente y si el cliente estaba en ruta ese dia.
     * Filtros opcionales: rango de fechas (fechaInicio / fechaFin), vendedores
     * (lista de CodAut) y ruta (TODOS, RUTA, FUERA).
     */
    function excelVisitas(Request $request)
    {
        [$inicio, $fin] = $this->rangoFechas($request);
        $varios = $inicio !== $fin;
        $vendedores = array_values(array_filter(array_map('intval', (array) ($request->vendedores ?? $request->vendedor))));
        $ruta = in_array($request->ruta, ['RUTA', 'FUERA']) ? $request->ruta : 'TODOS';
        // En ruta: le toca el dia de la visita o tiene un pedido de ese dia con
        // horario SE RECOGE (igual que en el mapa). DAYOFWEEK: 1 = domingo.
        $tocaDia = 'CASE DAYOFWEEK(v.fecha) WHEN 1 THEN c.do WHEN 2 THEN c.lu WHEN 3 THEN c.ma'
            . ' WHEN 4 THEN c.mi WHEN 5 THEN c.ju WHEN 6 THEN c.vi ELSE c.sa END';
        $enRuta = "(COALESCE($tocaDia, 0) = 1 OR EXISTS (SELECT 1 FROM tbpedidos pr WHERE pr.idCli = v.cliente_id"
            . " AND DATE(pr.fecha) = DATE(v.fecha) AND pr.deleted_at IS NULL AND UPPER(TRIM(pr.horario)) = 'SE RECOGE'))";

        $visitas = DB::table('misvisitas as v')
            ->leftJoin('tbclientes as c', 'c.Cod_Aut', '=', 'v.cliente_id')
            ->leftJoin('personal as p', 'p.CodAut', '=', 'v.personal_id')
            ->whereDate('v.fecha', '>=', $inicio)
            ->whereDate('v.fecha', '<=', $fin)
            ->when($vendedores, function ($q) use ($vendedores) {
                $q->whereIn('v.personal_id', $vendedores);
            })
            ->when($ruta === 'RUTA', function ($q) use ($enRuta) {
                $q->whereRaw($enRuta);
            })
            ->when($ruta === 'FUERA', function ($q) use ($enRuta) {
                $q->whereRaw("NOT $enRuta");
            })
            ->orderBy('v.fecha')
            ->orderBy('v.hora')
            ->orderBy('v.id')
            ->get([
                DB::raw('DATE(v.fecha) as dia'),
                'v.hora', 'v.estado', 'v.distancia', 'v.observacion',
                DB::raw('TRIM(c.Nombres) as cliente'),
                DB::raw("TRIM(CONCAT(TRIM(p.Nombre1), ' ', TRIM(p.App1))) as personal"),
                DB::raw("$enRuta as en_ruta"),
            ])
            ->all();

        // Columnas: con varios dias se agrega FECHA despues de No.
        $columnas = ['No' => 6];
        if ($varios) $columnas['FECHA'] = 11;
        $columnas += ['HORA' => 11, 'CLIENTE' => 45, 'ESTADO' => 12, 'PERSONAL' => 26, 'DISTANCIA' => 12,
            'NO VISITADO = DISTANCIA >100 Metros' => 20, 'OBSERVACION' => 24, 'EN RUTA/ FUERA DE RUTA' => 18,
            'COMENTARIO NO PEDIDO' => 40];
        $letras = [];
        foreach (array_keys($columnas) as $i => $titulo) {
            $letras[$titulo] = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
        }
        $ultimaCol = end($letras);
        $colDistancia = $letras['DISTANCIA'];
        $colNoVisitado = $letras['NO VISITADO = DISTANCIA >100 Metros'];
        $colRuta = $letras['EN RUTA/ FUERA DE RUTA'];
        $colComentario = $letras['COMENTARIO NO PEDIDO'];

        $libro = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Visitas');
        $hoja->setCellValue('A1', 'Sofia - Visitas del ' . date('d/m/Y', strtotime($inicio))
            . ($varios ? ' al ' . date('d/m/Y', strtotime($fin)) : '')
            . ($ruta === 'RUTA' ? ' (ruta normal)' : ($ruta === 'FUERA' ? ' (fuera de ruta)' : '')));
        $hoja->mergeCells("A1:{$ultimaCol}1");
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $hoja->fromArray(array_keys($columnas), null, 'A2');
        $hoja->getStyle("A2:{$ultimaCol}2")->getFont()->setBold(true);
        $hoja->getStyle("A2:{$ultimaCol}2")->getAlignment()->setWrapText(true)
            ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
        foreach ([$colNoVisitado . '2', $colRuta . '2'] as $celda) {
            $hoja->getStyle($celda)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('FFFF00');
        }

        $fila = 3;
        foreach ($visitas as $i => $v) {
            $distancia = $v->distancia !== null ? round((float) $v->distancia, 1) : null;
            $lejos = $distancia !== null && $distancia > 100;
            $valores = [$i + 1];
            if ($varios) $valores[] = date('d/m/Y', strtotime($v->dia));
            array_push($valores,
                $v->hora,
                $v->cliente,
                $v->estado,
                $v->personal,
                $distancia,
                $lejos ? 'NO VISITADO' : '',
                trim((string) $v->observacion),
                $v->en_ruta == 1 ? 'EN RUTA' : 'FUERA DE RUTA',
                // Comentario que el vendedor escribe al marcar NO PEDIDO.
                $v->estado === 'NO PEDIDO' ? trim((string) $v->observacion) : ''
            );
            $hoja->fromArray($valores, null, 'A' . $fila);
            $hoja->getStyle("$colComentario$fila")->getAlignment()->setWrapText(true);
            if ($lejos) {
                $hoja->getStyle("$colNoVisitado$fila")->getFont()->setBold(true)->getColor()->setRGB('C00000');
            }
            if ($v->en_ruta != 1) {
                $hoja->getStyle("$colRuta$fila")->getFont()->getColor()->setRGB('7030A0');
            }
            $fila++;
        }
        $ultima = max(2, $fila - 1);
        $hoja->getStyle("A2:$ultimaCol$ultima")->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $hoja->getStyle("{$colDistancia}3:$colDistancia$ultima")->getNumberFormat()->setFormatCode('#,##0.0');
        foreach ($columnas as $titulo => $ancho) {
            $hoja->getColumnDimension($letras[$titulo])->setWidth($ancho);
        }
        $hoja->freezePane('A3');
        $hoja->setAutoFilter("A2:$ultimaCol$ultima");

        $nombre = 'visitas_' . $inicio . ($varios ? '_' . $fin : '') . '.xlsx';
        return response()->streamDownload(function () use ($libro) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($libro))->save('php://output');
        }, $nombre, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
