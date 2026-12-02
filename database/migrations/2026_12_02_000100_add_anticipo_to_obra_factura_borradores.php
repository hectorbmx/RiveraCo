<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('obra_factura_borradores', function (Blueprint $table) {
            $table->decimal('amortizacion', 15, 2)->default(0);
            $table->string('amortizacion_leyenda', 120)->nullable();
            $table->uuid('anticipo_uuid')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('obra_factura_borradores', function (Blueprint $table) {
            $table->dropColumn(['amortizacion', 'amortizacion_leyenda', 'anticipo_uuid']);
        });
    }
};
