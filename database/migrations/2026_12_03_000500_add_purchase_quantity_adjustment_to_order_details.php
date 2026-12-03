<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orden_compra_detalles', function (Blueprint $table) {
            $table->decimal('cantidad_antes_ajuste', 15, 3)->nullable();
            $table->string('motivo_ajuste_cantidad', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orden_compra_detalles', function (Blueprint $table) {
            $table->dropColumn(['cantidad_antes_ajuste', 'motivo_ajuste_cantidad']);
        });
    }
};
