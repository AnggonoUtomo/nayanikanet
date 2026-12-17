<?php

use App\Modules\NusaNet\Billing\Application\Actions\ManagePayments;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
    $p = app(ManagePayments::class)->confirm($actor, $ctx, $input['invoice'], ['amount' => $input['amount'], 'method' => 'cash', 'paid_at' => '2026-12-01', 'reference' => '', 'idempotency_key' => $input['key']]);
    echo json_encode(['id' => $p->id]);
} catch (ValidationException) {
    echo json_encode(['error' => 'validation']);
} catch (Throwable $e) {
    echo get_class($e);
    exit(1);
}
