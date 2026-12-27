<?php

namespace App\Core\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/** NUSACORE-DELTA: database yang dikembalikan tidak boleh mengembalikan kepercayaan. */
class RecoveryState
{
    private function path(): string
    {
        return rtrim(config('recovery.root'), '/\\').'/state.json';
    }

    private function signature(array $row): string
    {
        return hash_hmac('sha256', json_encode($row, JSON_THROW_ON_ERROR), config('app.key'));
    }

    private function write(array $row): void
    {
        $path = $this->path();
        if (! is_dir(dirname($path)) && ! mkdir(dirname($path), 0700, true)) {
            throw new RuntimeException('Direktori pengaman pemulihan tidak tersedia.');
        }
        $tmp = $path.'.'.bin2hex(random_bytes(6));
        if (file_put_contents($tmp, json_encode(['data' => $row, 'mac' => $this->signature($row)], JSON_THROW_ON_ERROR), LOCK_EX) === false) {
            throw new RuntimeException('Penanda pemulihan belum dapat disimpan.');
        }
        chmod($tmp, 0600);
        if (! rename($tmp, $path)) {
            throw new RuntimeException('Penanda pemulihan belum dapat dipasang.');
        }
    }

    private function read(): array
    {
        $row = is_file($this->path()) ? json_decode(file_get_contents($this->path()), true) : null;
        if (! is_array($row) || ! is_array($row['data'] ?? null) || ! is_string($row['mac'] ?? null) || ! hash_equals($this->signature($row['data']), $row['mac']) || ! Str::isUuid($row['data']['generation'] ?? '')) {
            throw new RuntimeException('Pengaman pemulihan hilang atau tidak cocok. Operasi jaringan ditahan.');
        }

        return $row['data'];
    }

    /** Hanya saat migrasi pertama; bukan pemulihan otomatis dari file yang hilang. */
    public function initialize(): void
    {
        $existing = DB::table('application_recovery_state')->where('id', 1)->value('generation');
        if ($existing !== null) {
            $this->generation();

            return;
        }
        $row = file_exists($this->path()) ? $this->read() : ['generation' => (string) Str::uuid(), 'phase' => 'ready'];
        if (! file_exists($this->path())) {
            $this->write($row);
        }
        DB::table('application_recovery_state')->updateOrInsert(['id' => 1], ['generation' => $row['generation']]);
    }

    public function generation(): string
    {
        $row = $this->read();
        if (($row['phase'] ?? null) !== 'ready' || DB::table('application_recovery_state')->where('id', 1)->value('generation') !== $row['generation']) {
            throw new RuntimeException('Pemulihan belum tervalidasi. Operasi jaringan ditahan.');
        }

        return $row['generation'];
    }

    public function ready(): bool
    {
        try {
            $this->generation();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function begin(string $operation): void
    {
        $this->generation();
        $this->write(['generation' => (string) Str::uuid(), 'phase' => 'restoring', 'operation' => $operation]);
    }

    public function complete(): void
    {
        $row = $this->read();
        if (($row['phase'] ?? null) !== 'restoring') {
            throw new RuntimeException('Tidak ada pemulihan yang sedang diamankan.');
        }
        DB::transaction(function () use ($row): void {
            event(new DataRestored);
            DB::table('users')->update(['remember_token' => null]);
            foreach (['sessions', 'personal_access_tokens', 'password_reset_tokens'] as $table) {
                DB::table($table)->delete();
            }
            DB::table('application_recovery_state')->updateOrInsert(['id' => 1], ['generation' => $row['generation']]);
        });
        // Kegagalan sebelum titik ini mempertahankan phase restoring.
        $this->write(['generation' => $row['generation'], 'phase' => 'ready', 'invalid_before' => now()->toIso8601String()]);
    }

    public function freshEvidence(?string $at): bool
    {
        $this->generation();
        $barrier = $this->read()['invalid_before'] ?? null;

        return $barrier === null || ($at !== null && CarbonImmutable::parse($at)->gt(CarbonImmutable::parse($barrier)));
    }
}
