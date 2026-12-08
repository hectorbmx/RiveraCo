<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_recipient_rules', function (Blueprint $table) {
            $table->string('event', 80)->primary();
            $table->json('role_ids');
        });

        Schema::create('notification_recipient_overrides', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event', 80);
            $table->boolean('receive');
            $table->primary(['event', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_recipient_overrides');
        Schema::dropIfExists('notification_recipient_rules');
    }
};
