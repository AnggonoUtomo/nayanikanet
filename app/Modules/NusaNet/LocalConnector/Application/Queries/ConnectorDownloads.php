<?php

namespace App\Modules\NusaNet\LocalConnector\Application\Queries;

use App\Modules\NusaNet\LocalConnector\Application\Actions\PairInstallation;

class ConnectorDownloads
{
    public function artifact(string $platform): ?array
    {
        abort_unless(in_array($platform, ['windows-amd64', 'linux-amd64'], true), 404);
        $base = storage_path('app/private/connector-releases/'.PairInstallation::VERSION);
        $manifest = $base.'/manifest.json';
        if (! is_file($manifest)) {
            return null;
        }
        $data = json_decode(file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR);
        $row = $data[$platform] ?? null;
        $name = 'nusanet-connector-'.$platform.($platform === 'windows-amd64' ? '.exe' : '');
        $path = $base.'/'.$name;
        if (! $row || ! is_file($path) || ! hash_equals($row['sha256'], hash_file('sha256', $path))) {
            return null;
        }

        return ['path' => $path, 'name' => $name, 'sha256' => $row['sha256'], 'version' => PairInstallation::VERSION];
    }
}
