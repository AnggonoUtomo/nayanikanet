<?php

namespace App\Modules\NusaNet\CustomerService\Application\Actions;

use App\Modules\NusaNet\CustomerService\Application\Queries\CustomerCsv;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\CustomerImport;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CommitCustomerImport
{
    public function execute(User $actor, OperatorContext $context, array $input): array
    {
        Gate::forUser($actor)->authorize('import', [Customer::class, $context]);
        if (array_keys($input) !== ['token'] || ! is_string($input['token']) || strlen($input['token']) > 4194304) {
            throw ValidationException::withMessages(['token' => 'Konfirmasi impor tidak sah. Buat pratinjau baru.']);
        }
        try {
            $payload = json_decode(Crypt::decryptString($input['token']), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            throw ValidationException::withMessages(['token' => 'Pratinjau tidak sah. Unggah dan periksa kembali.']);
        }
        if (($payload['actor_id'] ?? null) !== $actor->id || ($payload['operator_id'] ?? null) !== $context->operatorId || ! is_array($payload['rows'] ?? null) || ! hash_equals($payload['key'] ?? '', hash('sha256', json_encode($payload['rows'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)))) {
            throw ValidationException::withMessages(['token' => 'Pratinjau bukan milik akun dan operator saat ini.']);
        }

        return DB::transaction(function () use ($actor, $context, $payload) {
            app(ManageCustomer::class)->lock($actor, $context, 'import');
            $previous = CustomerImport::where('operator_id', $context->operatorId)->where('import_key', $payload['key'])->first();
            if ($previous) {
                return $previous->result;
            }
            if (($payload['expires'] ?? 0) <= now()->timestamp) {
                throw ValidationException::withMessages(['token' => 'Pratinjau kedaluwarsa. Unggah kembali untuk validasi terbaru.']);
            }
            $rows = [];
            $created = 0;
            foreach (app(CustomerCsv::class)->validateRows($context, $payload['rows']) as $row) {
                $customer = null;
                if ($row['valid']) {
                    $customer = app(ManageCustomer::class)->create($actor, $context, $row['data']);
                    $created++;
                }
                $rows[] = ['line' => $row['line'], 'number' => $row['number'], 'status' => $customer ? 'CREATED' : 'FAILED', 'message' => $customer ? 'Pelanggan dibuat.' : implode(' ', $row['errors']), 'customer_id' => $customer?->id];
            }
            $result = ['created' => $created, 'failed' => count($rows) - $created, 'rows' => $rows];
            CustomerImport::create(['operator_id' => $context->operatorId, 'actor_id' => $actor->id, 'import_key' => $payload['key'], 'result' => $result]);
            app(RecordCustomerAudit::class)->execute($actor, $context->operatorId, 'customer.imported', null, ['created' => $created, 'failed' => $result['failed']]);

            return $result;
        });
    }
}
