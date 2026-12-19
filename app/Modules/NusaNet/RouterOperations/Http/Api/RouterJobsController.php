<?php

namespace App\Modules\NusaNet\RouterOperations\Http\Api;

use App\Modules\NusaNet\RouterOperations\Application\Actions\RouterJobProtocol;
use Illuminate\Http\Request;

class RouterJobsController
{
    public function lease(Request $r, RouterJobProtocol $a)
    {
        return response()->json($a->execute('lease', $r->json()->all(), $r->bearerToken() ?? ''));
    }

    public function ack(Request $r, string $id, RouterJobProtocol $a)
    {
        abort_unless($r->json('payload.job_id') === $id, 409);

        return response()->json($a->execute('ack', $r->json()->all(), $r->bearerToken() ?? ''));
    }

    public function result(Request $r, string $id, RouterJobProtocol $a)
    {
        abort_unless($r->json('payload.job_id') === $id, 409);

        return response()->json($a->execute('result', $r->json()->all(), $r->bearerToken() ?? ''));
    }
}
