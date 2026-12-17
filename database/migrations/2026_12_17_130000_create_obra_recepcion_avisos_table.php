<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('obra_recepcion_avisos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_compra_id')->constrained('ordenes_compra');
            $table->foreignId('obra_id')->constrained('obras');
            $table->string('estado', 20)->default('pendiente');
            $table->date('fecha_recepcion');
            $table->string('receptor_nombre', 160);
            $table->string('remision', 160)->nullable();
            $table->text('observaciones')->nullable();
            $table->json('partidas');
            $table->json('archivos');
            $table->foreignId('registrado_por')->constrained('users');
            $table->foreignId('revisado_por')->nullable()->constrained('users');
            $table->timestamp('revisado_at')->nullable();
            $table->text('motivo_devolucion')->nullable();
            $table->unsignedBigInteger('recepcion_id')->nullable();
            $table->timestamps();
            $table->index(['orden_compra_id', 'estado']);
        });
    }

    public function down(): void { Schema::dropIfExists('obra_recepcion_avisos'); }
};
