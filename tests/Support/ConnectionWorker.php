<?php

use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (DB::connection()->selectOne('select current_database() as name')->name !== 'nayanikanet_testing') {
    exit(2);
}
$input = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
$actor = User::findOrFail($input['actor']);
$ctx = app(ResolveOperatorContext::class)->resolve($actor, $input['operator']);
$p = app(ManageConnections::class)->create($actor, $ctx, ['name' => 'Profil serentak', 'mode' => 'local_connector', 'requirements' => [], 'request_key' => $input['key']]);
echo json_encode(['id' => $p->id]);
