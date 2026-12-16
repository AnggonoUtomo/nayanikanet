<?php

namespace App\Modules\NusaNet\OperatorManagement\Domain;

use Illuminate\Validation\ValidationException;

class OperatorSettingsRegistry
{
    public const GROUPS = ['profile' => 'Profil usaha', 'billing' => 'Penagihan', 'methods' => 'Metode pembayaran', 'connection' => 'Koneksi bawaan'];

    public function definitions(): array
    {
        $rows = [
            'profile.name' => ['profile', 'Nama operator', 'string', '', 200],
            'profile.address' => ['profile', 'Alamat usaha', 'string', '', 1000],
            'profile.phone' => ['profile', 'Telepon kontak', 'string', '', 40],
            'profile.timezone' => ['profile', 'Zona waktu', 'string', 'Asia/Jakarta', 64],
            'billing.invoice_prefix' => ['billing', 'Awalan nomor tagihan', 'string', 'INV', 20],
            'billing.receipt_prefix' => ['billing', 'Awalan kuitansi', 'string', 'KWT', 20],
            'billing.issue_day' => ['billing', 'Tanggal terbit', 'integer', 1, 28],
            'billing.due_day' => ['billing', 'Tanggal jatuh tempo', 'integer', 10, 28],
            'billing.grace_days' => ['billing', 'Masa tenggang (hari)', 'integer', 0, 31],
            'billing.footer' => ['billing', 'Catatan bawah tagihan', 'string', '', 1000],
            'payment.methods' => ['methods', 'Metode pembayaran manual', 'string_array', ['cash', 'bank_transfer'], 2],
            'network.default_mode' => ['connection', 'Mode pilihan awal', 'enum', 'local_connector', 32],
        ];
        $result = [];
        foreach ($rows as $key => [$group, $label, $type, $default, $max]) {
            $result[$key] = compact('key', 'group', 'label', 'type', 'default', 'max');
        }
        $result['payment.methods']['options'] = ['cash' => 'Tunai', 'bank_transfer' => 'Transfer manual'];
        $result['network.default_mode']['options'] = ['local_connector' => 'Local Connector', 'secure_tunnel' => 'Secure Tunnel', 'direct_api_ssl' => 'Direct API-SSL'];
        $result['profile.timezone']['options'] = ['Asia/Jakarta' => 'Asia/Jakarta', 'Asia/Makassar' => 'Asia/Makassar', 'Asia/Jayapura' => 'Asia/Jayapura'];

        return $result;
    }

    public function validate(string $group, array $current, array $patch): array
    {
        $definitions = $this->definitions();
        if (! isset(self::GROUPS[$group]) || ! $patch || array_is_list($patch)) {
            throw ValidationException::withMessages(['group' => 'Kelompok atau nilai pengaturan tidak sah.']);
        }
        foreach ($patch as $key => $value) {
            if (! isset($definitions[$key]) || $definitions[$key]['group'] !== $group) {
                throw ValidationException::withMessages(['values' => 'Kunci pengaturan tidak dikenal atau berbeda kelompok.']);
            }
        }
        $merged = array_replace($current, $patch);
        foreach ($definitions as $key => $d) {
            if ($d['group'] !== $group) {
                continue;
            }
            $value = $merged[$key];
            $valid = match ($d['type']) {
                'string' => is_string($value) && mb_strlen($value) <= $d['max'] && ! preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $value),
                'integer' => is_int($value) && $value >= ($key === 'billing.grace_days' ? 0 : 1) && $value <= $d['max'],
                'enum' => is_string($value) && isset($d['options'][$value]),
                'string_array' => is_array($value) && array_is_list($value) && count($value) >= 1 && count($value) <= $d['max']
                    && count(array_unique($value, SORT_REGULAR)) === count($value)
                    && ! array_filter($value, fn ($item) => ! is_string($item) || ! isset($d['options'][$item])),
                default => false,
            };
            if ($valid && in_array($key, ['profile.name', 'profile.address'], true)) {
                $valid = trim($value) !== '';
            }
            if ($valid && $key === 'profile.timezone') {
                $valid = in_array($value, timezone_identifiers_list(), true);
            }
            if ($valid && in_array($key, ['billing.invoice_prefix', 'billing.receipt_prefix'], true)) {
                $valid = (bool) preg_match('/^[A-Z0-9][A-Z0-9_-]{0,19}$/D', $value);
            }
            if (! $valid) {
                throw ValidationException::withMessages(['values.'.$key => $d['label'].' tidak sah. Periksa tipe dan batas nilai.']);
            }
        }
        if ($group === 'billing' && $merged['billing.due_day'] < $merged['billing.issue_day']) {
            throw ValidationException::withMessages(['values.billing.due_day' => 'Jatuh tempo harus sama atau sesudah tanggal terbit.']);
        }

        if (array_key_exists('profile.name', $patch)) {
            $patch['profile.name'] = trim($patch['profile.name']);
        }

        return $patch;
    }
}
