<?php

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['database.default' => 'mysql', 'database.connections.mysql.host' => '127.0.0.1',
    'database.connections.mysql.port' => 4200, 'database.connections.mysql.database' => $argv[1],
    'database.connections.mysql.username' => 'root', 'database.connections.mysql.password' => '',
    'cache.default' => 'array']);
DB::purge('mysql');
if (!preg_match('/^rivera_msg_test_[a-f0-9]{16}$/', $argv[1])) exit(2);
file_put_contents($argv[2].'/ready-'.$argv[3], 'ready');
$deadline = microtime(true) + 20;
while (!is_file($argv[2].'/start')) {
    if (microtime(true) > $deadline) exit(3);
    usleep(10000);
}
$a = App\Models\User::findOrFail((int) $argv[3]);
$b = App\Models\User::findOrFail($a->id === 1 ? 2 : 1);
$service = app(App\Services\Messaging\DirectMessages::class);
$id = $service->open($a, $b);
echo $id;
