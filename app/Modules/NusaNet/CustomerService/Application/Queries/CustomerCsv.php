<?php

namespace App\Modules\NusaNet\CustomerService\Application\Queries;

use App\Modules\NusaNet\CustomerService\Domain\CustomerInput;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\CustomerImport;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CustomerCsv
{
    public const HEADER = ['number', 'name', 'phone', 'notes', 'status', 'package_code'];

    public function preview(User $actor, OperatorContext $context, string $content): array
    {
        Gate::forUser($actor)->authorize('import', [Customer::class, $context]);
        if (strlen($content) > 1048576 || ! mb_check_encoding($content, 'UTF-8') || str_contains($content, "\0")) {
            throw ValidationException::withMessages(['file' => 'Gunakan CSV UTF-8 tanpa karakter kosong, maksimal 1 MiB.']);
        }
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, preg_replace('/^\xEF\xBB\xBF/', '', $content));
        rewind($stream);
        try {
            if (fgetcsv($stream, null, ',', '"', '') !== self::HEADER) {
                throw ValidationException::withMessages(['file' => 'Judul kolom harus sesuai format contoh: '.implode(',', self::HEADER)]);
            }
            $rows = [];
            $line = 1;
            while (($cells = fgetcsv($stream, null, ',', '"', '')) !== false) {
                $line++;
                if ($cells === [null]) {
                    continue;
                }
                if (count($rows) >= 1000) {
                    throw ValidationException::withMessages(['file' => 'Maksimal 1.000 baris data per impor.']);
                }
                $rows[] = ['line' => $line, 'cells' => $cells];
            }
        } finally {
            fclose($stream);
        }
        if (! $rows) {
            throw ValidationException::withMessages(['file' => 'Berkas belum memiliki baris data.']);
        }
        $key = hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        $token = Crypt::encryptString(json_encode(['actor_id' => $actor->id, 'operator_id' => $context->operatorId, 'key' => $key, 'expires' => now()->addMinutes(15)->timestamp, 'rows' => $rows], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        $checked = $this->validateRows($context, $rows);

        return ['token' => $token, 'import_key' => $key, 'rows' => array_map(fn ($row) => array_diff_key($row, ['data' => true]), $checked), 'valid' => count(array_filter($checked, fn ($row) => $row['valid'])), 'total' => count($checked),
            'completed' => CustomerImport::where('operator_id', $context->operatorId)->where('import_key', $key)->first()?->result];
    }

    public function validateRows(OperatorContext $context, array $rows): array
    {
        $numbers = array_map(fn ($row) => strtoupper(trim((string) ($row['cells'][0] ?? ''))), $rows);
        $existing = Customer::withTrashed()->where('operator_id', $context->operatorId)->whereIn('customer_number', $numbers)->pluck('customer_number')->all();
        $seen = [];
        $results = [];
        foreach ($rows as $index => $row) {
            $number = $numbers[$index];
            $errors = [];
            $data = [];
            if (count($row['cells']) !== count(self::HEADER)) {
                $errors[] = 'Jumlah kolom tidak sesuai format contoh.';
            } else {
                $input = array_combine(self::HEADER, array_map(fn ($value) => trim((string) $value), $row['cells']));
                if ($input['package_code'] !== '') {
                    $errors[] = 'Kosongkan package_code; impor ini hanya membuat pelanggan. Pengaitan paket memerlukan alur langganan.';
                }
                unset($input['package_code']);
                try {
                    $data = app(CustomerInput::class)->validate($input);
                } catch (ValidationException $exception) {
                    $errors = [...$errors, ...array_merge(...array_values($exception->errors()))];
                }
            }
            if (isset($seen[$number])) {
                $errors[] = 'Nomor pelanggan berulang di dalam berkas.';
            }
            if (in_array($number, $existing, true)) {
                $errors[] = 'Nomor pelanggan sudah digunakan pada operator ini.';
            }
            $seen[$number] = true;
            $results[] = ['line' => $row['line'], 'number' => $number, 'name' => (string) ($row['cells'][1] ?? ''), 'phone' => (string) ($row['cells'][2] ?? ''), 'valid' => ! $errors, 'errors' => $errors, 'data' => $data];
        }

        return $results;
    }
}
