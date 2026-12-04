<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anulacion TOTAL o PARCIAL: un dato que se elige al anular y sale en el
 * reporte de anulados. La anulacion en si no cambia (todo el comprobante).
 * Los anulados de antes quedan en NULL y se leen como TOTAL.
 */
class AddTipoAnulacionToFacturas extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('facturas', 'tipo_anulacion')) {
            Schema::table('facturas', function (Blueprint $table) {
                $table->string('tipo_anulacion', 10)->nullable()->after('motivo_anulacion');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('facturas', 'tipo_anulacion')) {
            Schema::table('facturas', function (Blueprint $table) {
                $table->dropColumn('tipo_anulacion');
            });
        }
    }
}
