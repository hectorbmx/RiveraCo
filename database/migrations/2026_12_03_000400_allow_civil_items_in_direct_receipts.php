<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE compra_recepcion_directa_detalles MODIFY producto_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            if (DB::table('compra_recepcion_directa_detalles')->whereNull('producto_id')->exists()) {
                throw new LogicException('Existen recepciones de insumos civiles. Conserva la columna producto_id como opcional.');
            }
            DB::statement('ALTER TABLE compra_recepcion_directa_detalles MODIFY producto_id BIGINT UNSIGNED NOT NULL');
        }
    }
};
