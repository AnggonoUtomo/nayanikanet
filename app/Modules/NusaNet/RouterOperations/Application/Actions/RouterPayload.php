<?php

namespace App\Modules\NusaNet\RouterOperations\Application\Actions;

use App\Modules\NusaNet\LocalConnector\Application\Actions\ManageInstallations;

class RouterPayload
{
    public const CODES = ['COMPLETED', 'UNREACHABLE', 'TLS_FAILED', 'AUTH_FAILED', 'PERMISSION_DENIED', 'PARSE_FAILED', 'RESULT_LIMIT', 'UNSUPPORTED_VERSION', 'UNSUPPORTED_AUTH', 'IDENTITY_UNAVAILABLE', 'LOCAL_SECRET_UNAVAILABLE', 'EXECUTION_UNKNOWN'];

    public static function canonical(array $d): array
    {
        foreach ($d as &$v) {
            if (is_array($v)) {
                $v = self::canonical($v);
            }
        }unset($v);
        if (! array_is_list($d)) {
            ksort($d, SORT_STRING);
        }

        return $d;
    }

    public function normalize(string $op, array $raw): array
    {
        $v = app(ManageInstallations::class);
        if ($op === 'lease') {
            return $v->validate($raw, [], []);
        }
        $rules = ['job_id' => 'required|ulid', 'lease_id' => 'required|uuid'];
        if ($op === 'result') {
            $rules += ['code' => 'required|in:'.implode(',', self::CODES), 'observation' => 'present|nullable|array'];
        }
        $d = $v->validate($raw, array_keys($rules), $rules);
        if ($op === 'result') {
            $o = $d['observation'];
            $has = in_array($d['code'], ['COMPLETED', 'UNSUPPORTED_VERSION', 'IDENTITY_UNAVAILABLE'], true);
            abort_unless($has === is_array($o), 422);
            if ($has) {
                $keys = ['identity', 'version', 'model', 'architecture', 'uptime', 'fingerprint', 'client', 'permissions', 'capabilities', 'profiles', 'secrets', 'active'];
                $rules = [];
                foreach (['identity', 'version', 'model', 'architecture', 'uptime'] as $k) {
                    $rules[$k] = 'required|string|max:256|regex:/^[^\x00-\x1f]+$/u';
                }
                $rules += ['fingerprint' => 'present|nullable|regex:/^[a-f0-9]{64}
$/D', 'client' => 'required|in:native-read/1', 'permissions' => 'present|nullable|string|max:256|regex:/^[a-z,!-]*$/D', 'capabilities' => 'present|array', 'profiles' => 'present|array|max:250', 'secrets' => 'present|array|max:250', 'active' => 'present|array|max:250'];
                $o = $v->validate($o, $keys, $rules);
                $o['fingerprint'] ??= '';
                $o['permissions'] ??= '';
                abort_unless(! array_diff(array_keys($o['capabilities']), ['profile', 'secret', 'active']), 422);
                foreach ($o['capabilities'] as $b) {
                    abort_unless(is_bool($b), 422);
                }
                foreach (['profiles' => ['.id', 'name'], 'secrets' => ['.id', 'name', 'profile', 'service', 'disabled'], 'active' => ['.id', 'name', 'service', 'uptime']] as $kind => $fields) {
                    abort_unless(array_is_list($o[$kind]), 422);
                    $seen = [];
                    foreach ($o[$kind] as $row) {
                        abort_unless(is_array($row) && ! array_diff(array_keys($row), $fields), 422);
                        foreach ($row as $value) {
                            abort_unless(is_string($value) && strlen($value) <= 256 && ! preg_match('/[\x00-\x1f]/', $value), 422);
                        }
                        abort_unless(! empty($row['.id']) && ! empty($row['name']) && ! isset($seen[$row['.id']]), 422);
                        $seen[$row['.id']] = true;
                        if ($kind === 'secrets') {
                            abort_unless(in_array($row['disabled'] ?? null, ['true', 'false'], true), 422);
                            abort_unless(in_array($row['service'] ?? null, ['pppoe', 'any'], true), 422);
                        }
                        if ($kind === 'active') {
                            abort_unless(($row['service'] ?? null) === 'pppoe', 422);
                        }
                    }
                }
                if ($d['code'] === 'COMPLETED') {
                    abort_unless($o['fingerprint'] !== '' && count($o['capabilities']) === 3 && ! in_array(false, $o['capabilities'], true) && preg_match('/^[67][.]/', $o['version']), 422);
                }
                if ($o['capabilities'] === []) {
                    $o['capabilities'] = (object) [];
                }
                $d['observation'] = $o;
            }
        }

        return self::canonical($d);
    }
}
