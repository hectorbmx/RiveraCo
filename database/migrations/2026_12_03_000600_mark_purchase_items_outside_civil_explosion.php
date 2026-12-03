<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orden_compra_detalles', function (Blueprint $table) {
            $table->boolean('fuera_explosion_civil')->default(false);
        });

        // Recupera los adicionales anteriores identificados expresamente al capturarse.
        DB::table('orden_compra_detalles')
            ->whereNull('obra_civil_insumo_id')
            ->whereNull('obra_requisicion_detalle_id')
            ->whereNull('civil_concept_id')
            ->whereNotNull('producto_id')
            ->whereIn(DB::raw('LOWER(TRIM(notas))'), ['no viene en la explosion', 'no viene en la explosión'])
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('ordenes_compra as oc')
                ->join('obras as o', 'o.id', '=', 'oc.obra_id')
                ->whereColumn('oc.id', 'orden_compra_detalles.orden_compra_id')
                ->whereIn(DB::raw('UPPER(o.tipo_obra)'), ['OBRA_CIVIL', 'CIVIL']))
            ->update(['fuera_explosion_civil' => true]);
    }

    public function down(): void
    {
        Schema::table('orden_compra_detalles', function (Blueprint $table) {
            $table->dropColumn('fuera_explosion_civil');
        });
    }
};
