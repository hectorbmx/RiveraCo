<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('obra_requisiciones', function (Blueprint $table) {
            $table->foreignId('planeacion_gasto_id')->nullable()->constrained('obra_planeacion_gastos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('obra_requisiciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('planeacion_gasto_id');
        });
    }
};
