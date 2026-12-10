<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE compra_recepciones_directas MODIFY obra_id BIGINT UNSIGNED NULL, MODIFY almacen_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        if (DB::table('compra_recepciones_directas')->whereNull('obra_id')->orWhereNull('almacen_id')->exists()) {
            throw new RuntimeException('Hay recepciones de oficina registradas. Conserva esos registros antes de revertir.');
        }
        DB::statement('ALTER TABLE compra_recepciones_directas MODIFY obra_id BIGINT UNSIGNED NOT NULL, MODIFY almacen_id BIGINT UNSIGNED NOT NULL');
    }
};
