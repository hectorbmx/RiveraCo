<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('obra_requisicion_detalles', function (Blueprint $table) {
            $table->foreignId('obra_civil_insumo_id')->nullable()
                ->constrained('obra_civil_insumos')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('obra_requisicion_detalles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('obra_civil_insumo_id');
        });
    }
};
