<?php

namespace App\Modules\NusaNet\NetworkConnection\Infrastructure;

use Illuminate\Validation\ValidationException;

class TunnelRegistry
{
    private function read(string $path): array
    {
        $absolute = str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path);
        if (! $absolute || str_starts_with($path, '\\\\') || is_link($path) || ! is_file($path) || filesize($path) > 131072
            || (PHP_OS_FAMILY !== 'Windows' && (fileperms($path) & 0022))) {
            throw ValidationException::withMessages(['gateway_key' => 'Daftar gateway tepercaya belum tersedia. Hubungi pengelola server.']);
        }

        return json_decode(file_get_contents($path), true, 20, JSON_THROW_ON_ERROR);
    }

    public function gateways(): array
    {
        $path = config('secure_tunnel.registry');
        if (! is_string($path) || $path === '') {
            return [];
        }
        $data = $this->read($path);
        abort_unless(($data['version'] ?? null) === 1 && is_array($data['gateways'] ?? null), 409);

        return $data['gateways'];
    }

    public function gateway(string $key): array
    {
        $gateway = $this->gateways()[$key] ?? null;
        if (! is_array($gateway)) {
            throw ValidationException::withMessages(['gateway_key' => 'Gateway belum didaftarkan pengelola server.']);
        }

        return $gateway;
    }

    public function peer(string $gateway, string $peer, string $operator, string $connection): array
    {
        $g = $this->gateway($gateway);
        $policy = $this->read($g['policy'] ?? '');
        $rows = array_values(array_filter($policy['peers'] ?? [], fn ($p) => ($p['peer_id'] ?? null) === $peer
            && ($p['operator_id'] ?? null) === $operator && ($p['connection_id'] ?? null) === $connection));
        $p = count($rows) === 1 ? $rows[0] : [];
        $ip = $p['address'] ?? '';
        $private = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && (str_starts_with($ip, '10.')
            || str_starts_with($ip, '192.168.') || preg_match('/^172\.(1[6-9]|2[0-9]|3[01])\./', $ip));
        if (($policy['version'] ?? null) !== 1 || ! $private || ! is_int($p['port'] ?? null) || $p['port'] < 1024 || $p['port'] > 65535
            || ! preg_match('/^[a-f0-9]{64}$/D', $p['fingerprint'] ?? '') || ! is_string($p['server_name'] ?? null)
            || $p['server_name'] === '' || ! is_string($p['ca_pem'] ?? null) || strlen($p['ca_pem']) > 65536) {
            throw ValidationException::withMessages(['peer_id' => 'Peer, operator, profil atau target TLS belum cocok dengan penetapan pusat.']);
        }
        $p = array_intersect_key($p, array_flip(['operator_id', 'connection_id', 'peer_id', 'address', 'port', 'server_name', 'ca_pem', 'fingerprint']));
        ksort($p);

        return $p;
    }

    public static function digest(array $peer): string
    {
        ksort($peer);

        return hash('sha256', json_encode($peer, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function options(string $operator, string $connection, string $peer): array
    {
        $options = [];
        try {
            foreach ($this->gateways() as $key => $gateway) {
                try {
                    $this->peer($key, $peer, $operator, $connection);
                    $options[] = ['key' => $key, 'name' => (string) ($gateway['name'] ?? $key)];
                } catch (\Throwable) {
                    continue;
                }
            }
        } catch (\Throwable) {
            return [];
        }

        return $options;
    }
}
