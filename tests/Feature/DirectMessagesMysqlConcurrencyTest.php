<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class DirectMessagesMysqlConcurrencyTest extends TestCase
{
    public function test_dos_procesos_crean_una_sola_conversacion(): void
    {
        $this->assertSame('rivera_v2_testing', DB::connection()->getDatabaseName());
        $this->assertSame('127.0.0.1', DB::connection()->getConfig('host'));
        $database = 'rivera_msg_test_'.bin2hex(random_bytes(8));
        $dir = storage_path('framework/testing/'.$database);
        if (!is_dir($dir) && !mkdir($dir, 0700, true)) $this->fail('No se pudo crear el directorio de prueba.');
        $processes = [];
        try {
            DB::statement("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            config(['database.connections.mysql.database' => $database]);
            DB::purge('mysql');
            Schema::create('users', function (Blueprint $table) { $table->id(); $table->string('name'); });
            (require database_path('migrations/2025_11_24_190700_create_permission_tables.php'))->up();
            Schema::create('user_permission_overrides', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id'); $table->unsignedBigInteger('permission_id'); $table->string('effect');
            });
            (require database_path('migrations/2026_12_15_120000_create_internal_messaging_tables.php'))->up();
            DB::table('users')->insert([['id' => 1, 'name' => 'A'], ['id' => 2, 'name' => 'B']]);
            $permission = \Spatie\Permission\Models\Permission::findOrCreate('mensajeria.access', 'web');
            foreach ([1, 2] as $id) \App\Models\User::findOrFail($id)->givePermissionTo($permission);
            foreach ([1, 2] as $number) {
                $process = new Process([PHP_BINARY, base_path('tests/Support/messaging_mysql_worker.php'), $database, $dir, (string) $number]);
                $process->setTimeout(25)->start();
                $processes[] = $process;
            }
            $deadline = microtime(true) + 15;
            while ((!is_file($dir.'/ready-1') || !is_file($dir.'/ready-2')) && microtime(true) < $deadline) usleep(20000);
            $this->assertFileExists($dir.'/ready-1');
            $this->assertFileExists($dir.'/ready-2');
            file_put_contents($dir.'/start', 'start');
            foreach ($processes as $process) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
            }
            $this->assertSame(trim($processes[0]->getOutput()), trim($processes[1]->getOutput()));
            $this->assertSame(1, DB::table('message_conversations')->count());
            $this->assertSame(2, DB::table('message_participants')->count());
        } finally {
            foreach ($processes as $process) if ($process->isRunning()) $process->stop();
            config(['database.connections.mysql.database' => 'rivera_v2_testing']);
            DB::purge('mysql');
            if (preg_match('/^rivera_msg_test_[a-f0-9]{16}$/', $database)) DB::statement("DROP DATABASE IF EXISTS `$database`");
            foreach (['ready-1', 'ready-2', 'start'] as $file) if (is_file($dir.'/'.$file)) unlink($dir.'/'.$file);
            if (is_dir($dir)) rmdir($dir);
        }
    }
}
