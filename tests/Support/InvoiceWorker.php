<?php

use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (DB::connection()->getDatabaseName() !== 'nayanikanet_testing') {
    exit(2);
}
try {
    $input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
    $actor = User::findOrFail($input['actor']);
    $ctx = app(ResolveOperatorContext::class)->resolve($actor, $input['operator']);
    echo json_encode(app(ManageInvoices::class)->generate($actor, $ctx, ['period' => '2026-12', 'mode' => 'publish']), JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    echo get_class($e).': '.$e->getMessage();
    exit(1);
}
