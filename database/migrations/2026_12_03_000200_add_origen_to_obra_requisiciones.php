<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('obra_requisiciones', function (Blueprint $table) {
            $table->string('origen', 30)->default('regular');
        });

        DB::table('obra_requisiciones')->whereIn('id', DB::table('obra_requisicion_detalles')
            ->select('obra_requisicion_id')->whereNotNull('obra_civil_insumo_id'))
            ->update(['origen' => 'insumos_obra_civil']);
    }

    public function down(): void
    {
        Schema::table('obra_requisiciones', fn (Blueprint $table) => $table->dropColumn('origen'));
    }
};
