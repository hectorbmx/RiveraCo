<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('giralda_botes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('herramienta_id')->unique()->constrained('herramientas')->restrictOnDelete();
            $table->string('tipo', 30);
            $table->decimal('apertura_m', 8, 3)->nullable();
            $table->decimal('diametro_m', 8, 3)->nullable();
            $table->decimal('altura_m', 8, 3)->nullable();
            $table->unsignedSmallInteger('numero_dientes')->nullable();
            $table->string('tipo_diente')->nullable();
            $table->string('rima')->nullable();
            $table->string('acople')->nullable();
            $table->string('procedencia')->nullable();
            $table->string('ubicacion_inicial')->nullable();
            $table->text('notas_iniciales')->nullable();
            $table->timestamp('verificado_at')->nullable();
            $table->timestamps();
        });

        Schema::create('giralda_bote_maquina', function (Blueprint $table) {
            $table->foreignId('bote_id')->constrained('giralda_botes')->cascadeOnDelete();
            $table->foreignId('maquina_id')->constrained('maquinas')->cascadeOnDelete();
            $table->primary(['bote_id', 'maquina_id']);
        });

        Schema::create('giralda_bote_asignaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bote_id')->constrained('giralda_botes')->restrictOnDelete();
            $table->foreignId('obra_maquina_id')->constrained('obra_maquina')->restrictOnDelete();
            $table->foreignId('reservado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('entregado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cerrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('responsable')->nullable();
            $table->string('condicion_salida')->nullable();
            $table->string('condicion_regreso')->nullable();
            $table->string('cierre', 20)->nullable();
            $table->timestamp('salida_at')->nullable();
            $table->timestamp('cierre_at')->nullable();
            $table->timestamps();
            $table->index(['bote_id', 'cierre_at']);
        });

        Schema::create('giralda_bote_mantenimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bote_id')->constrained('giralda_botes')->restrictOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo', 20);
            $table->text('trabajo');
            $table->string('condicion_antes')->nullable();
            $table->string('condicion_despues')->nullable();
            $table->decimal('costo', 12, 2)->nullable();
            $table->timestamp('finalizado_at')->nullable();
            $table->timestamps();
        });

        Schema::create('giralda_bote_consumos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bote_asignacion_id')->constrained('giralda_bote_asignaciones')->restrictOnDelete();
            $table->foreignId('documento_detalle_id')->constrained('inventario_documento_detalles')->restrictOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('piezas');
            $table->date('fecha');
            $table->string('notas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('giralda_bote_consumos');
        Schema::dropIfExists('giralda_bote_mantenimientos');
        Schema::dropIfExists('giralda_bote_asignaciones');
        Schema::dropIfExists('giralda_bote_maquina');
        Schema::dropIfExists('giralda_botes');
    }
};
