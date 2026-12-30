<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Datos de Compras (condición de pago) e Inventario (entrega prevista y documentos de recepción) leídos por la API de Odoo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('abastecimiento_compra', function (Blueprint $t) {
            $t->date('fecha_prevista')->nullable()->after('fecha_orden');
            $t->string('condicion_pago', 120)->nullable()->after('importe_total');
            $t->json('recepciones')->nullable()->after('condicion_pago');
        });
    }

    public function down(): void
    {
        Schema::table('abastecimiento_compra', fn (Blueprint $t) => $t->dropColumn(['fecha_prevista', 'condicion_pago', 'recepciones']));
    }
};
