<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('obra_factura_pagos', fn (Blueprint $table) => $table->unsignedBigInteger('obra_id')->nullable()->change());
    }

    public function down(): void
    {
        if (DB::table('obra_factura_pagos')->whereNull('obra_id')->exists()) {
            throw new RuntimeException('Hay cobros registrados sin obra. Conserva esos registros antes de revertir la migración.');
        }

        Schema::table('obra_factura_pagos', fn (Blueprint $table) => $table->unsignedBigInteger('obra_id')->nullable(false)->change());
    }
};
