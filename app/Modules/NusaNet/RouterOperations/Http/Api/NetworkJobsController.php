<?php

namespace App\Modules\NusaNet\RouterOperations\Http\Api;

use App\Modules\NusaNet\RouterOperations\Application\Actions\NetworkJobProtocol;
use Illuminate\Http\Request;

class NetworkJobsController
{
    public function lease(Request $r, NetworkJobProtocol $a)
    {
        return response()->json($a->execute('lease', $r->json()->all(), $r->bearerToken() ?? ''));
    }

    public function ack(Request $r, string $id, NetworkJobProtocol $a)
    {
        abort_unless($r->json('payload.job_id') === $id, 409);

        return response()->json($a->execute('ack', $r->json()->all(), $r->bearerToken() ?? ''));
    }

    public function result(Request $r, string $id, NetworkJobProtocol $a)
    {
        abort_unless($r->json('payload.job_id') === $id, 409);

        return response()->json($a->execute('result', $r->json()->all(), $r->bearerToken() ?? ''));
    }
}
