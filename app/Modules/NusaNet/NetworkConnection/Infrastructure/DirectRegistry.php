<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure;

use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use Illuminate\Validation\ValidationException;

class DirectRegistry
{
    private function read(string $path): array
    {
        $absolute = str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path);
        if (! $absolute || str_starts_with($path, '\\\\') || is_link($path) || ! is_file($path) || filesize($path) > 131072
            || (PHP_OS_FAMILY !== 'Windows' && (fileperms($path) & 0022))) {
            throw ValidationException::withMessages(['reader_key' => 'Daftar pembaca langsung belum tersedia. Hubungi pengelola server.']);
        }

        return json_decode(file_get_contents($path), true, 20, JSON_THROW_ON_ERROR);
    }

    public function readers(): array
    {
        $path = config('direct_api_ssl.registry');
        if (! is_string($path) || $path === '') {
            return [];
        }
        $data = $this->read($path);
        abort_unless(($data['version'] ?? null) === 1 && is_array($data['readers'] ?? null), 409);

        return $data['readers'];
    }

    public function reader(string $key): array
    {
        $reader = $this->readers()[$key] ?? null;
        if (! is_array($reader)) {
            throw ValidationException::withMessages(['reader_key' => 'Pembaca belum ditetapkan pengelola server.']);
        }

        return $reader;
    }

    public function target(string $reader, string $target, string $operator, string $connection): array
    {
        $r = $this->reader($reader);
        $policy = $this->read($r['policy'] ?? '');
        $rows = array_values(array_filter($policy['peers'] ?? [], fn ($p) => ($p['transport'] ?? null) === 'direct_api_ssl'
            && ($p['peer_id'] ?? null) === $target && ($p['operator_id'] ?? null) === $operator && ($p['connection_id'] ?? null) === $connection));
        $p = count($rows) === 1 ? $rows[0] : [];
        abort_unless(($policy['version'] ?? null) === 1 && filter_var($p['address'] ?? '', FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
            && preg_match('/^[a-f0-9]{64}$/D', $p['fingerprint'] ?? '') && is_string($p['server_name'] ?? null) && $p['server_name'] !== ''
            && is_string($p['ca_pem'] ?? null) && strlen($p['ca_pem']) <= 65536 && is_int($p['service_port'] ?? null) && $p['service_port'] >= 1 && $p['service_port'] <= 65535, 409);
        $profile = NetworkConnection::where('operator_id', $operator)->findOrFail($connection);
        $sources = $p['source_cidrs'] ?? [];
        $expected = $profile->requirements['source_cidrs'] ?? [];
        sort($sources);
        sort($expected);
        abort_unless($profile->mode === 'direct_api_ssl' && ($p['host'] ?? null) === ($profile->requirements['host'] ?? null)
            && ($p['port'] ?? null) === ($profile->requirements['port'] ?? null) && $sources === $expected && count($sources) > 0, 409);
        $p = array_intersect_key($p, array_flip(['transport', 'operator_id', 'connection_id', 'peer_id', 'host', 'address', 'port', 'service_port', 'source_cidrs', 'server_name', 'ca_pem', 'fingerprint']));
        $p['source_cidrs'] = $sources;
        ksort($p);

        return $p;
    }

    public static function digest(array $target, array $reader): string
    {
        ksort($target);

        return hash('sha256', json_encode([$target, $reader['read_command'] ?? []], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function options(string $operator, string $connection): array
    {
        $options = [];
        try {
            foreach ($this->readers() as $key => $reader) {
                $policy = $this->read($reader['policy'] ?? '');
                foreach ($policy['peers'] ?? [] as $p) {
                    if (($p['operator_id'] ?? null) !== $operator || ($p['connection_id'] ?? null) !== $connection) {
                        continue;
                    }
                    try {
                        $this->target($key, $p['peer_id'] ?? '', $operator, $connection);
                        $options[] = ['reader_key' => $key, 'target_key' => $p['peer_id'], 'name' => (string) ($reader['name'] ?? $key).' / '.$p['peer_id']];
                    } catch (\Throwable) {
                        continue;
                    }
                }
            }
        } catch (\Throwable) {
            return [];
        }

        return $options;
    }
}
