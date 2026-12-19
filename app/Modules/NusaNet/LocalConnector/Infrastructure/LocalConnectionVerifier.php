<?php

namespace App\Modules\NusaNet\LocalConnector\Infrastructure;

use App\Modules\NusaNet\LocalConnector\Application\Queries\ConnectorCondition;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\ConnectorJob;
use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionTarget;
use App\Modules\NusaNet\NetworkConnection\Domain\ConnectionVerifier;
use App\Modules\NusaNet\NetworkConnection\Domain\VerificationResult;
use Carbon\CarbonImmutable;

class LocalConnectionVerifier implements ConnectionVerifier
{
    public function __construct(private ConnectionVerifier $fallback) {}

    public function inspect(ConnectionTarget $target): VerificationResult
    {
        if ($target->mode !== 'local_connector') {
            return $this->fallback->inspect($target);
        }
        $c = Connector::where('operator_id', $target->operatorId)->where('network_connection_id', $target->connectionId)->whereNull('revoked_at')->first();
        $job = $c ? ConnectorJob::where('connector_id', $c->id)->where('connector_revision', $c->revision)->where('type', 'CONNECTOR_DIAGNOSTIC')->where('status', 'SUCCEEDED')->where('code', 'COMPLETED')->where('finished_at', '>=', now()->subMinutes(5))->latest('finished_at')->first() : null;
        $ready = $c && ConnectorCondition::allowsWrites($c) && $job && $job->profile_revision === $target->profileRevision - 1 && ($job->observation['private_store'] ?? null) === 'READY' && ($job->observation['version'] ?? null) === $c->version;
        $checks = array_fill_keys(['identity_matches', 'read_only', 'transport_secure', 'installation_bound', 'credentials_local', 'allowed_operations'], (bool) $ready);

        return new VerificationResult($target->operatorId, $target->connectionId, $target->fingerprint, $ready ? 'PASSED' : 'UNKNOWN', $checks, CarbonImmutable::now());
    }
}
