<?php
if (($_GET['t'] ?? '') !== 'g6f5zv3azvuxyt') { http_response_code(404); exit; }
ini_set('display_errors', '1');
error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');
try {
    require __DIR__.'/../vendor/autoload.php';
    $app = require __DIR__.'/../bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    echo "boot ok\n";
    echo "== backup ==\n";
    $code = $kernel->call('backup:run', ['--keep' => '7']);
    echo $kernel->output();
    echo "EXIT=$code\n";
    echo "\n== migrate ==\n";
    $code = $kernel->call('migrate', ['--force' => true]);
    echo $kernel->output();
    echo "EXIT=$code\n";
    echo "\n== schema ==\n";
    foreach (['close_reason', 'close_note'] as $col) {
        echo $col.'='.(Illuminate\Support\Facades\Schema::hasColumn('demands', $col) ? 'yes' : 'no')."\n";
    }
    echo "demands_rows=".Illuminate\Support\Facades\DB::table('demands')->count()."\n";
    echo "closed_rows=".Illuminate\Support\Facades\DB::table('demands')->where('status', 'closed')->count()."\n";
    @unlink(__FILE__);
    echo "\nDONE self-removed\n";
} catch (Throwable $e) {
    echo "ERR: ".get_class($e).": ".$e->getMessage()."\n".$e->getFile().':'.$e->getLine()."\n";
}
