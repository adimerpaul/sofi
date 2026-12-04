<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bitacora de los cambios de nombre de camion (pantalla Camiones).
 *
 * La placa no es una llave: es el texto del camion copiado en pedidos,
 * comprobantes, entregas, cierres... Renombrar un camion reescribe ese texto
 * en todas esas tablas desde una fecha; aca queda quien lo hizo, desde cuando
 * y cuantas filas toco cada tabla, para poder revisarlo o deshacerlo.
 */
class CreateCamionCambios extends Migration
{
    public function up()
    {
        Schema::create('camion_cambios', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('placa_anterior', 50);
            $table->string('placa_nueva', 50);
            // Null = se renombro todo el historial.
            $table->date('desde')->nullable();
            // {"tbpedidos": 120, "facturas": 30, ...}
            $table->text('filas')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('usuario', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('camion_cambios');
    }
}
