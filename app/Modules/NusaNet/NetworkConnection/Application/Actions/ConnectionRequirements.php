<?php

namespace App\Modules\NusaNet\NetworkConnection\Application\Actions;

use Illuminate\Validation\ValidationException;

class ConnectionRequirements
{
    private function invalid(): never
    {
        throw ValidationException::withMessages(['requirements' => 'Periksa persyaratan mode. Jangan masukkan URL, jaringan lokal, sumber terbuka atau rahasia.']);
    }

    public function validate(string $mode, array $input): array
    {
        $keys = match ($mode) {
            'local_connector' => [],'secure_tunnel' => ['peer_identity'],'direct_api_ssl' => ['host', 'port', 'source_cidrs'],default => $this->invalid()
        };
        if (array_diff(array_keys($input), $keys)) {
            $this->invalid();
        }
        if ($mode === 'local_connector') {
            return [];
        }
        if ($mode === 'secure_tunnel') {
            $peer = $input['peer_identity'] ?? null;
            if (! is_string($peer) || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,99}$/D', $peer)) {
                $this->invalid();
            }

            return ['peer_identity' => $peer];
        }
        $host = $input['host'] ?? null;
        $port = $input['port'] ?? 8729;
        $sources = $input['source_cidrs'] ?? null;
        if (! is_string($host) || strlen($host) > 253 || ! preg_match('/^[A-Za-z0-9.:-]+$/D', $host)) {
            $this->invalid();
        }
        $host = strtolower(rtrim($host, '.'));
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! $this->publicIp($host)) {
                $this->invalid();
            }
        } elseif (! str_contains($host, '.') || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || preg_match('/(?:^|\.)(localhost|local|internal|lan|test)$/D', $host)) {
            $this->invalid();
        }
        if ((! is_int($port) && ! (is_string($port) && ctype_digit($port))) || (int) $port < 1 || (int) $port > 65535) {
            $this->invalid();
        }
        if (! is_array($sources) || ! array_is_list($sources) || count($sources) < 1 || count($sources) > 16) {
            $this->invalid();
        }
        $cidrs = [];
        foreach ($sources as $source) {
            if (! is_string($source) || ! preg_match('~^([a-fA-F0-9:.]+)(?:/([0-9]{1,3}))?$~D', $source, $m) || ! $this->publicIp($m[1])) {
                $this->invalid();
            }
            $v6 = str_contains($m[1], ':');
            $prefix = isset($m[2]) ? (int) $m[2] : ($v6 ? 128 : 32);
            if ($prefix < ($v6 ? 64 : 24) || $prefix > ($v6 ? 128 : 32)) {
                $this->invalid();
            }
            $packed = inet_pton($m[1]);
            $network = '';
            foreach (str_split($packed) as $i => $byte) {
                $bits = max(0, min(8, $prefix - $i * 8));
                $network .= chr(ord($byte) & ($bits === 0 ? 0 : (255 << (8 - $bits)) & 255));
            }
            $canonical = inet_ntop($network);
            if (! $this->publicIp($canonical)) {
                $this->invalid();
            }
            $cidrs[] = $canonical.'/'.$prefix;
        }
        $cidrs = array_values(array_unique($cidrs));
        sort($cidrs, SORT_STRING);

        return ['host' => $host, 'port' => (int) $port, 'source_cidrs' => $cidrs];
    }

    private function publicIp(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
        $packed = inet_pton($ip);
        if (strlen($packed) === 4) {
            return ord($packed[0]) < 224 && ord($packed[0]) !== 0 && ! (ord($packed[0]) === 100 && ord($packed[1]) >= 64 && ord($packed[1]) <= 127);
        }

        return (ord($packed[0]) & 0xE0) === 0x20;
    }
}
