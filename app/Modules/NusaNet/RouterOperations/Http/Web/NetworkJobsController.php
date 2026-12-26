<?php

namespace App\Modules\NusaNet\RouterOperations\Http\Web;

use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\RouterOperations\Application\Actions\NetworkJobs;
use App\Modules\NusaNet\RouterOperations\Application\Queries\NetworkJobsData;
use App\Modules\NusaNet\RouterOperations\Infrastructure\NetworkWriterRegistry;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJob;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class NetworkJobsController
{
    public function index(Request $r, NetworkJobsData $data)
    {
        $ctx = app(RequestOperatorContext::class)->current;
        Gate::forUser($r->user())->authorize('viewAny', [NetworkJob::class, $ctx]);

        return Inertia::render('NusaNet/NetworkJobs/Index', $data->for($r));
    }

    public function store(Request $r, string $id, NetworkJobs $a)
    {
        $a->request($r->user(), app(RequestOperatorContext::class)->current, $id, $r->except('_token'));

        return to_route('tenant.network-jobs.index', status: 303);
    }

    public function cancel(Request $r, string $id, NetworkJobs $a)
    {
        $a->cancel($r->user(), app(RequestOperatorContext::class)->current, $id);

        return back(303);
    }

    public function emergency(Request $r, NetworkJobs $a)
    {
        $a->emergency($r->user(), $r->only('enabled', 'reason'));

        return back(303);
    }

    public function prepare(Request $r, string $id, NetworkWriterRegistry $a)
    {
        try {
            $a->prepare($r->user(), $id, $r->except('_token'));
        } catch (AuthorizationException|ValidationException $e) {
            throw $e;
        } catch (\Throwable) {
            throw ValidationException::withMessages(['form' => 'Akses tulis belum dapat disimpan. Periksa registry dan penetapan target pada server.']);
        } finally {
            $r->replace([]);
            $r->query->remove('username');
            $r->query->remove('password');
            $r->session()->forget('_old_input');
        }

        return back(303)->withHeaders(['Cache-Control' => 'private, no-store']);
    }

    public function platformPrepare(Request $r, string $connection, string $id, NetworkWriterRegistry $a)
    {
        Gate::forUser($r->user())->authorize('platform.network-connections.prepare');
        Router::where('network_connection_id', $connection)->findOrFail($id);

        return $this->prepare($r, $id, $a);
    }
}
