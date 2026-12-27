<?php

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\ReportingOperations\Infrastructure\Seeders\LifecycleExampleSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || DB::connection()->selectOne('SELECT current_database() AS name')->name !== 'nayanikanet_testing') {
    exit(2);
}
try {
    $input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
    if (! Operator::whereKey($input['operator_id'])->where('code', 'LATIHAN-NUSANET')->exists()) {
        exit(2);
    }
    echo "READY\n";
    flush();
    echo json_encode(app(LifecycleExampleSeeder::class)->run('LATIHAN-NUSANET', true), JSON_THROW_ON_ERROR), "\n";
} catch (Throwable $exception) {
    echo get_class($exception), "\n";
    exit(1);
}
