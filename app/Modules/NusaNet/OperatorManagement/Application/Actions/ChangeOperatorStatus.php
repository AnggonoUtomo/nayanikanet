<?php

namespace App\Modules\NusaNet\OperatorManagement\Application\Actions;

use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ChangeOperatorStatus
{
    public function version(Operator $op): string
    {
        return hash('sha256', $op->id.'|'.$op->status.'|'.(int) $op->revision);
    }

    public function execute(User $actor, string $id, array $input): void
    {
        Gate::forUser($actor)->authorize('update', Operator::class);
        if (array_diff(array_keys($input), ['status', 'reason', 'version'])) {
            throw ValidationException::withMessages(['status' => 'Kolom tidak dikenal.']);
        }
        $data = Validator::make($input, ['status' => 'required|in:ACTIVE,SUSPENDED,CLOSED', 'reason' => 'required|string|min:5|max:1000', 'version' => 'required|string|size:64'], ['required' => 'Kolom :attribute wajib diisi.', 'min' => 'Alasan sedikitnya lima karakter.'])->validate();
        DB::transaction(function () use ($actor, $id, $data) {
            $op = Operator::whereKey($id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('update', Operator::class);
            if (! hash_equals($this->version($op), $data['version'])) {
                throw ValidationException::withMessages(['version' => 'Data berubah. Muat ulang halaman.']);
            }
            $allowed = ['DRAFT' => ['CLOSED'], 'PENDING_ACTIVATION' => ['ACTIVE', 'CLOSED'], 'ACTIVE' => ['SUSPENDED', 'CLOSED'], 'SUSPENDED' => ['ACTIVE', 'CLOSED'], 'CLOSED' => []];
            if (! in_array($data['status'], $allowed[$op->status], true)) {
                throw ValidationException::withMessages(['status' => 'Perpindahan status tidak diizinkan.']);
            }
            if ($data['status'] === 'ACTIVE' && ! OperatorMembership::activeOwners($id)->exists()) {
                throw ValidationException::withMessages(['status' => 'Owner aktif dan terverifikasi wajib tersedia.']);
            }
            if ($data['status'] === 'CLOSED') {
                // Daftar diperluas bersama domain operasional; penutupan tidak menghapus data.
                foreach (['customers', 'service_locations', 'internet_packages', 'subscriptions', 'invoices', 'payments', 'routers', 'connection_profiles'] as $table) {
                    if (Schema::hasTable($table) && (! Schema::hasColumn($table, 'operator_id') || DB::table($table)->where('operator_id', $id)->exists())) {
                        throw ValidationException::withMessages(['status' => 'Penutupan memerlukan pemeriksaan retensi data operasional.']);
                    }
                }
            }
            $before = $op->status;
            $op->update(['status' => $data['status'], ...($data['status'] === 'ACTIVE' && ! $op->activated_at ? ['activated_at' => now()] : [])]);
            app(RecordOperatorAudit::class)->execute($actor, $id, 'operator.status.changed', ['status' => $before], ['status' => $op->status], ['reason' => trim($data['reason'])]);
        });
    }
}
