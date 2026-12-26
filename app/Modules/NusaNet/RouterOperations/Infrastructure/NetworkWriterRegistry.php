<?php

namespace App\Modules\NusaNet\RouterOperations\Infrastructure;

use App\Core\Features\ModuleAvailability;
use App\Modules\NusaNet\RouterOperations\Application\Actions\NetworkJobs;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkWriteAccess;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class NetworkWriterRegistry
{
    private function read(string $path): array
    {
        abort_unless((str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) && ! str_starts_with($path, '\\\\') && ! is_link($path) && is_file($path) && filesize($path) <= 131072 && (PHP_OS_FAMILY === 'Windows' || ! (fileperms($path) & 0022)), 409);

        return json_decode(file_get_contents($path), true, 20, JSON_THROW_ON_ERROR);
    }

    public function entries(): array
    {
        $path = config('network_jobs.registry');
        if (! $path) {
            return [];
        }
        $data = $this->read($path);
        abort_unless(($data['version'] ?? null) === 1 && is_array($data['writers'] ?? null), 409);

        return $data['writers'];
    }

    public function target(string $key, Router $r): array
    {
        $e = $this->entries()[$key] ?? null;
        abort_unless(is_array($e) && ($e['operator_id'] ?? null) === $r->operator_id && ($e['router_id'] ?? null) === $r->id && ($e['connection_id'] ?? null) === $r->network_connection_id && ($e['transport'] ?? null) === $r->transport && in_array($r->transport, ['secure_tunnel', 'direct_api_ssl'], true), 409);
        $command = $e['command'] ?? [];
        abort_unless(is_array($command) && count($command) > 0 && count($command) <= 30 && is_string($command[0]) && is_file($command[0]) && ! is_link($command[0]) && (PHP_OS_FAMILY === 'Windows' || ! (fileperms($command[0]) & 0022)), 409);
        abort_unless((str_starts_with($command[0], '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $command[0])) && ! str_starts_with($command[0], '\\\\'), 409);
        foreach ($command as $arg) {
            abort_unless(is_string($arg) && ! preg_match('/[\x00-\x1f\x7f]/', $arg), 409);
        }
        $policy = $this->read($e['policy'] ?? ($command[2] ?? ''));
        $peers = array_values(array_filter($policy['peers'] ?? [], fn ($p) => ($p['operator_id'] ?? null) === $r->operator_id && ($p['connection_id'] ?? null) === $r->network_connection_id && ($p['peer_id'] ?? null) === ($e['peer_id'] ?? null) && ($p['transport'] ?? '') === ($r->transport === 'secure_tunnel' ? '' : 'direct_api_ssl')));
        abort_unless(($policy['version'] ?? null) === 1 && count($peers) === 1 && ($peers[0]['fingerprint'] ?? null) === $r->fingerprint, 409);

        // Program Go memeriksa TLS, alamat, DNS tetap dan sumber Direct sebelum mutasi.
        return [...$e, 'hash' => hash('sha256', json_encode([$e, $policy, hash_file('sha256', $command[0])], JSON_THROW_ON_ERROR))];
    }

    public function options(Router $r): array
    {
        $out = [];
        try {
            foreach ($this->entries() as $key => $e) {
                try {
                    $this->target($key, $r);
                    $out[] = ['key' => $key, 'name' => (string) ($e['name'] ?? $key)];
                } catch (\Throwable) {
                    continue;
                }
            }
        } catch (\Throwable) {
        }

        return $out;
    }

    public function prepare(User $u, string $router, array $input): void
    {
        abort_unless(app(ModuleAvailability::class)->active('nusanet.router-operations'), 403);
        Gate::forUser($u)->authorize('platform.network-connections.prepare');
        abort_unless(array_diff(array_keys($input), ['writer_key', 'username', 'password']) === [], 422);
        $v = Validator::make($input, ['writer_key' => 'required|string|max:160', 'username' => 'required|string|max:128|not_regex:/[\x00-\x1f\x7f]/', 'password' => 'required|string|max:512|not_regex:/[\x00-\x1f\x7f]/'])->validate();
        DB::transaction(function () use ($u, $router, $v) {
            $r = Router::lockForUpdate()->findOrFail($router);
            $entry = $this->target($v['writer_key'], $r);
            $a = NetworkWriteAccess::firstOrNew(['operator_id' => $r->operator_id, 'router_id' => $r->id]);
            $a->fill(['writer_key' => $v['writer_key'], 'target_hash' => $entry['hash'], 'username' => $v['username'], 'password' => $v['password'], 'prepared_by' => $u->id, 'revision' => ($a->exists ? $a->revision : 0) + 1]);
            $a->save();
            app(NetworkJobs::class)->audit('network_writer.prepared', $u, 'router', $r->id, ['operator_id' => $r->operator_id, 'revision' => $a->revision]);
        });
    }
}
