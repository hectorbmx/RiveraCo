<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE sat_cfdis MODIFY sat_download_request_id BIGINT UNSIGNED NULL');
        } else {
            Schema::table('sat_cfdis', function (Blueprint $table) {
                $table->unsignedBigInteger('sat_download_request_id')->nullable()->change();
            });
        }

        Schema::table('pagos_proveedores', function (Blueprint $table) {
            $table->foreignId('sat_cfdi_id')->nullable()->constrained('sat_cfdis')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('sat_cfdis')->whereNull('sat_download_request_id')->exists()
            || DB::table('pagos_proveedores')->whereNotNull('sat_cfdi_id')->exists()) {
            throw new LogicException('Existen facturas cargadas o pagos ligados a un CFDI. Conserva la migración para mantener los vínculos.');
        }

        Schema::table('pagos_proveedores', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sat_cfdi_id');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE sat_cfdis MODIFY sat_download_request_id BIGINT UNSIGNED NOT NULL');
        } else {
            Schema::table('sat_cfdis', function (Blueprint $table) {
                $table->unsignedBigInteger('sat_download_request_id')->change();
            });
        }
    }
};
