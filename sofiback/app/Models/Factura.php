<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Venta o factura registrada desde el sistema web.
 *
 * Modelo propio, aparte de tbventas (que es del sistema de caja). Las
 * relaciones apuntan a las tablas legadas que ya son maestro de cada cosa:
 * el cliente a tbclientes y el usuario a personal.
 */
class Factura extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'facturas';

    protected $fillable = [
        'user_id',
        'cliente_id',
        'vendedor_ci',
        'fecha',
        'hora',
        // Dia en que el camion lo entrega: el del pedido o, en venta directa,
        // el que elige caja. Ver AddFechaEntregaToFacturas.
        'fecha_entrega',
        'nit',
        'nombre',
        'tipo_comprobante',
        'tipo_pago',
        // Partes del cobro; en MIXTO suman el total. Ver AddMontosPagoToFacturas.
        'monto_efectivo',
        'monto_qr',
        'estado',
        'subtotal',
        'descuento',
        'total',
        'observacion',
        'pedido_nro',
        'pedido_tipo',
        // Camion de una venta directa; en lo que sale de un pedido es el del pedido.
        'placa',
        // Retorno parcial: de que comprobante salio y en que punto del reparto
        // nace. Ver AddRetornoParcialToFacturas.
        'factura_origen_id',
        'confirmado_camion',
        'entregado_camion',
        'nro_factura',
        'codigo_sucursal',
        'codigo_punto_venta',
        'cuf',
        'cufd',
        'codigo_control',
        'codigo_recepcion',
        'estado_siat',
        'mensaje_siat',
        'fecha_emision',
        // Cuando el SIAT la recibio de verdad; ver AddFechaEnvioSiatToFacturas.
        'fecha_envio_siat',
        // Fuera del control de envio al SIAT; ver AddSiatOcultaToFacturas.
        'siat_oculta',
        'siat_oculta_motivo',
        'siat_oculta_por',
        'siat_oculta_at',
        'xml',
        'leyenda',
        'online',
        'motivo_anulacion',
        'anulacion_observacion',
        'anulado_at',
        'anulado_por',
        // TOTAL o PARCIAL, elegido al anular; ver AddTipoAnulacionToFacturas.
        'tipo_anulacion',
    ];

    /** El XML enviado al SIAT pesa varios KB y no lo usa ninguna pantalla. */
    protected $hidden = ['xml'];

    protected $casts = [
        'fecha'      => 'date',
        'subtotal'   => 'decimal:2',
        'descuento'  => 'decimal:2',
        'total'      => 'decimal:2',
        'online'     => 'boolean',
        'siat_oculta' => 'boolean',
        'anulado_at' => 'datetime',
        // Lo que cambio al editar: ver App\Services\ModificacionFactura.
        'modificacion_campos' => 'array',
        // Lo que se cambio del pedido al cobrar: ver App\Services\CambioPedido.
        'cambio_pedido'        => 'boolean',
        'cambio_pedido_campos' => 'array',
    ];

    public function detalles()
    {
        return $this->hasMany(FacturaDetalle::class);
    }

    /** TOTAL o PARCIAL; los anulados de antes no lo guardaban y eran todos TOTAL. */
    public function tipoAnulacion()
    {
        return $this->tipo_anulacion === 'PARCIAL' ? 'PARCIAL' : 'TOTAL';
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id', 'Cod_Aut');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id', 'CodAut');
    }

    /** El vendedor se enlaza por CI, que es como lo guarda tbclientes. */
    public function vendedor()
    {
        return $this->belongsTo(User::class, 'vendedor_ci', 'ci');
    }

    public function scopeActivas($query)
    {
        return $query->where('estado', 'ACTIVO');
    }
}
