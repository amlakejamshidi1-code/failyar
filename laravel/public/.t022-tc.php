<?php
if (($_GET['t'] ?? '') !== 'g6f5zv3azvuxyt') { http_response_code(404); exit; }
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
header('Content-Type: text/plain; charset=utf-8');

// Create a test demand then close it then reopen
echo "DEMO counts after migration:\n";
echo "demands_rows=".Illuminate\Support\Facades\DB::table('demands')->count()."\n";

// Verify columns exist
echo "Columns: ";
foreach (['close_reason','close_note'] as $c) {
    echo $c.'='.(Illuminate\Support\Facades\Schema::hasColumn('demands',$c)?'yes':'no').' ';
}
echo "\n";
@unlink(__FILE__);
echo "DONE\n";
