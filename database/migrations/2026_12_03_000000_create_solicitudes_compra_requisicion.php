<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_compra_requisicion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('obra_requisicion_id')->unique()
                ->constrained('obra_requisiciones')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->foreignId('solicitud_compra_requisicion_id')->nullable()
                ->constrained('solicitudes_compra_requisicion')->restrictOnDelete();
        });

        $autorizadas = DB::table('obra_requisiciones as r')
            ->select('r.id', 'r.autorizado_at as created_at', 'r.autorizado_at as updated_at')
            ->whereIn('r.estado', ['autorizada', 'en_surtido', 'surtida_parcial'])
            ->whereNotNull('r.autorizado_at')
            ->whereColumn('r.autorizado_por', '<>', 'r.solicitado_por')
            ->whereExists(function ($query) {
                $query->selectRaw('1')->from('obra_requisicion_detalles as d')
                    ->whereColumn('d.obra_requisicion_id', 'r.id')
                    ->where('d.item_type', 'producto')
                    ->whereColumn('d.cantidad_autorizada', '>', 'd.cantidad_surtida')
                    ->whereNotIn('d.estado', ['cancelada', 'rechazada']);
            });

        DB::table('solicitudes_compra_requisicion')
            ->insertUsing(['obra_requisicion_id', 'created_at', 'updated_at'], $autorizadas);
    }

    public function down(): void
    {
        Schema::table('ordenes_compra', function (Blueprint $table) {
            $table->dropConstrainedForeignId('solicitud_compra_requisicion_id');
        });

        Schema::dropIfExists('solicitudes_compra_requisicion');
    }
};
