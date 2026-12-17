<?php

use App\Modules\NusaNet\CustomerService\Application\Actions\CommitCustomerImport;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// Proses khusus pengujian konkurensi; tidak boleh mengarah ke DB aplikasi.
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (DB::connection()->getDatabaseName() !== 'nayanikanet_testing') {
    exit(2);
}
try {
    $input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
    $actor = User::findOrFail($input['actor']);
    $context = app(ResolveOperatorContext::class)->resolve($actor, $input['operator']);
    $result = app(CommitCustomerImport::class)->execute($actor, $context, ['token' => $input['token']]);
    echo json_encode($result, JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    echo get_class($exception);
    exit(1);
}
