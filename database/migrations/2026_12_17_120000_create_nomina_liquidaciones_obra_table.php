<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('nomina_liquidaciones_obra', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('corrida_id');
            $table->unsignedBigInteger('recibo_id');
            $table->unsignedBigInteger('empleado_id');
            $table->date('semana_inicio');
            $table->date('semana_fin');
            $table->decimal('comisiones', 14, 2)->default(0);
            $table->decimal('horas_extra', 14, 2)->default(0);
            $table->json('detalle');
            $table->timestamps();
            $table->unique(['recibo_id'], 'nom_liq_obra_recibo_unique');
            $table->unique(['empleado_id', 'semana_inicio', 'semana_fin'], 'nom_liq_obra_empleado_semana_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nomina_liquidaciones_obra');
    }
};
