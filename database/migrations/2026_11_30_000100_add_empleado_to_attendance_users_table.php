<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_users', function (Blueprint $table) {
            $table->integer('empleado_id')->nullable();
            $table->foreign('empleado_id')->references('id_Empleado')->on('empleados')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendance_users', function (Blueprint $table) {
            $table->dropForeign(['empleado_id']);
            $table->dropColumn('empleado_id');
        });
    }
};
