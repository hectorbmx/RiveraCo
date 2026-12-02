<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('obra_empleado', function (Blueprint $table) {
            $table->foreignId('concepto_sueldo_id')->nullable()->constrained('obra_planeacion_gastos');
        });

        Schema::table('nomina_recibos', function (Blueprint $table) {
            $table->foreignId('costo_obra_id')->nullable()->constrained('obras');
            $table->foreignId('costo_obra_concepto_id')->nullable()->constrained('obra_planeacion_gastos');
            $table->decimal('costo_obra_sueldo', 14, 2)->nullable();
            $table->string('costo_obra_revision')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('nomina_recibos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('costo_obra_concepto_id');
            $table->dropConstrainedForeignId('costo_obra_id');
            $table->dropColumn(['costo_obra_sueldo', 'costo_obra_revision']);
        });

        Schema::table('obra_empleado', function (Blueprint $table) {
            $table->dropConstrainedForeignId('concepto_sueldo_id');
        });
    }
};
