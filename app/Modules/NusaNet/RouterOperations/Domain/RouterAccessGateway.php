<?php

namespace App\Modules\NusaNet\RouterOperations\Domain;

use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\DirectProvision;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\TunnelProvision;

interface RouterAccessGateway
{
    /** @return array{NetworkConnection, ?Connector, TunnelProvision|DirectProvision|null} */
    public function lock(string $operator, string $profile, ?string $id): array;

    public function options(string $operator): array;

    public function tunnelReady(NetworkConnection $p, TunnelProvision $t): bool;

    public function directReady(NetworkConnection $p, DirectProvision $t): bool;
}
