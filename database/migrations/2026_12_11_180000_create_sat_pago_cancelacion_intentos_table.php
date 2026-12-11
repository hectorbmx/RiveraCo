<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sat_pago_cancelacion_intentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sat_factura_pago_id')->constrained('sat_factura_pagos')->cascadeOnDelete();
            $table->foreignId('solicitado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo', 2)->nullable();
            $table->uuid('sustitucion_uuid')->nullable();
            $table->dateTime('fecha_envio')->nullable();
            $table->string('estado', 24);
            $table->dateTime('estado_detectado_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sat_pago_cancelacion_intentos');
    }
};
