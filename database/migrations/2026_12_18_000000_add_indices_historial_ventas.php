<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indices para los filtros del historial de ventas.
 *
 * El unico indice que tocaba fecha_venta era el compuesto
 * (cliente_id, fecha_venta), que no sirve para filtrar u ordenar por fecha
 * sin acotar primero el cliente: el historial terminaba haciendo scan
 * completo + filesort sobre las ~6,000 filas en cada peticion.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->index('fecha_venta', 'ventas_fecha_venta_index');
            $table->index('estado', 'ventas_estado_index');
            $table->index('tipo_pago', 'ventas_tipo_pago_index');
        });

        Schema::table('clientes', function (Blueprint $table) {
            $table->index('zona', 'clientes_zona_index');
            $table->index('tipo', 'clientes_tipo_index');
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropIndex('ventas_fecha_venta_index');
            $table->dropIndex('ventas_estado_index');
            $table->dropIndex('ventas_tipo_pago_index');
        });

        Schema::table('clientes', function (Blueprint $table) {
            $table->dropIndex('clientes_zona_index');
            $table->dropIndex('clientes_tipo_index');
        });
    }
};
