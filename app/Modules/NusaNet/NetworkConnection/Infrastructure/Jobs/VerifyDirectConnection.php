<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure\Jobs;

use App\Modules\NusaNet\NetworkConnection\Application\Actions\ManageConnections;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Gate;

class VerifyDirectConnection implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 85;

    public function __construct(public string $actorId, public string $profileId, public int $revision, public string $attemptId) {}

    public function handle(): void
    {
        $actor = User::find($this->actorId);
        $p = NetworkConnection::find($this->profileId);
        if (! $actor || ! $p || $p->updated_at->lt(now()->subMinutes(2)) || $p->mode !== 'direct_api_ssl' || $p->status !== 'VERIFYING' || $p->revision !== $this->revision
            || $p->attempt_id !== $this->attemptId || ! Gate::forUser($actor)->allows('verify', NetworkConnection::class)) {
            return;
        }
        app(ManageConnections::class)->finishVerification($actor, $p);
    }
}
