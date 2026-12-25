<?php
if (($_GET['t'] ?? '') !== 'g6f5zv3azvuxyt') { http_response_code(404); exit; }
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
header('Content-Type: text/plain; charset=utf-8');
foreach (['agencies','users','customers','properties','demands'] as $t) {
    try { echo $t.'='.Illuminate\Support\Facades\DB::table($t)->count()."\n"; }
    catch (Throwable $e) { echo $t.'=ERR '.$e->getMessage()."\n"; }
}
echo "demand_status=".json_encode(Illuminate\Support\Facades\DB::table('demands')->select('status', Illuminate\Support\Facades\DB::raw('count(*) as c'))->groupBy('status')->pluck('c','status'))."\n";
echo "migrations_tail=".json_encode(Illuminate\Support\Facades\DB::table('migrations')->orderByDesc('id')->limit(3)->pluck('migration'))."\n";
@unlink(__FILE__);
echo "DONE\n";
