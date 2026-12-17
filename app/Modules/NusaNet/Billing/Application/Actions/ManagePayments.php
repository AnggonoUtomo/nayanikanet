<?php

namespace App\Modules\NusaNet\Billing\Application\Actions;

use App\Modules\NusaNet\Billing\Infrastructure\PaymentProofs;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Payment;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\BillingConfiguration;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManagePayments
{
    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function input(array $input): array
    {
        if (array_diff(array_keys($input), ['amount', 'method', 'paid_at', 'reference', 'idempotency_key', 'proof'])) {
            $this->invalid('form', 'Kolom pembayaran tidak dikenal.');
        }
        $amount = $input['amount'] ?? null;
        if (! is_int($amount) && ! (is_string($amount) && preg_match('/^[0-9]{1,12}$/D', $amount))) {
            $this->invalid('amount', 'Nominal harus bilangan bulat rupiah tanpa pemisah.');
        }
        $input['reference'] = is_string($input['reference'] ?? null) ? trim($input['reference']) : ($input['reference'] ?? '');
        $data = validator($input, ['amount' => 'required|integer|min:1|max:999999999999', 'method' => 'required|in:cash,bank_transfer', 'paid_at' => 'required|date_format:Y-m-d|after_or_equal:2000-01-01', 'reference' => ['nullable', 'string', 'max:120', 'not_regex:/[\x00-\x1f\x7f]/'], 'idempotency_key' => 'required|uuid', 'proof' => 'nullable|file|mimetypes:image/jpeg,image/png,image/webp,application/pdf|max:2048'], ['*' => 'Periksa nominal, metode, tanggal, referensi dan bukti (JPEG/PNG/WebP/PDF, maksimal 2 MiB).'])->validate();
        $data['amount'] = (int) $data['amount'];
        $data['reference'] = $data['reference'] === '' ? null : $data['reference'];
        $data['proof_sha256'] = isset($data['proof']) ? hash_file('sha256', $data['proof']->getRealPath()) : null;

        return $data;
    }

    public function confirm(User $actor, OperatorContext $ctx, string $invoiceId, array $input): Payment
    {
        Gate::forUser($actor)->authorize('create', [Payment::class, $ctx]);
        $data = $this->input($input);
        $fingerprint = hash('sha256', json_encode([$invoiceId, $data['amount'], $data['method'], $data['paid_at'], $data['reference'], $data['proof_sha256']], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $ctx, $invoiceId, $data, $fingerprint) {
            $operator = Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('create', [Payment::class, $ctx]);
            $invoice = Invoice::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($invoiceId);
            $previous = Payment::where('operator_id', $ctx->operatorId)->where('idempotency_key', $data['idempotency_key'])->first();
            if ($previous) {
                if (! hash_equals($previous->request_fingerprint, $fingerprint)) {
                    $this->invalid('idempotency_key', 'Kunci permintaan sudah dipakai untuk isi berbeda. Muat ulang dan periksa riwayat.');
                }

                return $previous;
            }
            $referenceKey = $data['reference'] === null ? null : hash('sha256', mb_strtolower($data['reference'], 'UTF-8'));
            if ($referenceKey && Payment::where('operator_id', $ctx->operatorId)->where('reference_key', $referenceKey)->exists()) {
                $this->invalid('reference', 'Referensi sudah dipakai, termasuk pada pembayaran yang dibatalkan.');
            }
            $config = app(BillingConfiguration::class)->read($actor, $ctx);
            if (! in_array($data['method'], $config['payment.methods'], true)) {
                $this->invalid('method', 'Metode pembayaran sudah tidak diizinkan operator.');
            }
            if ($data['paid_at'] > CarbonImmutable::now($operator->timezone)->toDateString()) {
                $this->invalid('paid_at', 'Tanggal pembayaran tidak boleh melewati hari ini pada zona waktu operator.');
            }
            if (! in_array($invoice->status, ['UNPAID', 'PARTIAL'], true)) {
                $this->invalid('invoice', 'Hanya tagihan terbit yang belum lunas dapat dibayar.');
            }
            $paid = (int) Payment::where('operator_id', $ctx->operatorId)->where('invoice_id', $invoice->id)->where('status', 'CONFIRMED')->sum('amount');
            $remaining = $invoice->total - $paid;
            if ($remaining !== $invoice->outstanding) {
                $this->invalid('invoice', 'Sisa tagihan perlu diperiksa operator sebelum pembayaran.');
            }
            if ($data['amount'] > $remaining) {
                $this->invalid('amount', 'Nominal melebihi sisa tagihan terbaru. Muat ulang dan periksa riwayat.');
            }
            $period = substr($data['paid_at'], 0, 7);
            DB::table('receipt_sequences')->insertOrIgnore(['operator_id' => $ctx->operatorId, 'period' => $period, 'last_number' => 0]);
            $sequence = DB::table('receipt_sequences')->where('operator_id', $ctx->operatorId)->where('period', $period);
            $next = (int) (clone $sequence)->value('last_number') + 1;
            $sequence->update(['last_number' => $next]);
            $id = (string) Str::ulid();
            $proof = isset($data['proof']) ? app(PaymentProofs::class)->store($ctx->operatorId, $id, $data['proof']) : [];
            $payment = new Payment;
            $payment->forceFill(['id' => $id, 'operator_id' => $ctx->operatorId, 'customer_id' => $invoice->customer_id, 'invoice_id' => $invoice->id, 'receipt_number' => $config['billing.receipt_prefix'].'/'.str_replace('-', '', $period).'/'.str_pad((string) $next, 6, '0', STR_PAD_LEFT), 'amount' => $data['amount'], 'method' => $data['method'], 'paid_at' => $data['paid_at'], 'reference' => $data['reference'], 'reference_key' => $referenceKey, 'idempotency_key' => $data['idempotency_key'], 'request_fingerprint' => $fingerprint, 'status' => 'CONFIRMED', 'received_by' => $actor->id, 'confirmed_at' => now(), 'revision' => 1, 'receipt_snapshot' => [...$invoice->snapshot, 'invoice_number' => $invoice->number, 'period' => $invoice->period->format('Y-m'), 'received_by' => User::findOrFail($actor->id)->name, 'outstanding_after' => $remaining - $data['amount']], ...$proof])->save();
            $this->recalculate($invoice);
            $this->audit($actor, $payment, 'payment.confirmed');

            return $payment;
        });
    }

    public function void(User $actor, OperatorContext $ctx, string $id, array $input): Payment
    {
        Gate::forUser($actor)->authorize('void', [Payment::class, $ctx]);
        if (array_diff(array_keys($input), ['revision', 'reason'])) {
            $this->invalid('form', 'Kolom pembatalan tidak dikenal.');
        }
        if (is_string($input['reason'] ?? null)) {
            $input['reason'] = trim($input['reason']);
        }$data = validator($input, ['revision' => 'required|integer|min:1', 'reason' => 'required|string|min:5|max:500'], ['*' => 'Isi versi dan alasan pembatalan 5–500 karakter.'])->validate();

        return DB::transaction(function () use ($actor, $ctx, $id, $data) {
            Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('void', [Payment::class, $ctx]);
            $payment = Payment::where('operator_id', $ctx->operatorId)->findOrFail($id);
            $invoice = Invoice::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($payment->invoice_id);
            $payment->refresh();
            if ($payment->status !== 'CONFIRMED' || $payment->revision !== (int) $data['revision']) {
                $this->invalid('revision', 'Pembayaran sudah berubah atau dibatalkan. Muat ulang rincian.');
            }
            if (! in_array($invoice->status, ['PARTIAL', 'PAID'], true)) {
                $this->invalid('invoice', 'Status tagihan tidak sesuai pembayaran terkonfirmasi.');
            }
            $payment->forceFill(['status' => 'VOIDED', 'revision' => $payment->revision + 1, 'voided_at' => now(), 'voided_by' => $actor->id, 'void_reason' => $data['reason']])->save();
            $this->recalculate($invoice);
            $this->audit($actor, $payment, 'payment.voided');

            return $payment;
        });
    }

    private function recalculate(Invoice $invoice): void
    {
        $paid = (int) Payment::where('operator_id', $invoice->operator_id)->where('invoice_id', $invoice->id)->where('status', 'CONFIRMED')->sum('amount');
        $outstanding = $invoice->total - $paid;
        if ($outstanding < 0) {
            throw new \LogicException('Jumlah pembayaran melebihi tagihan.');
        }
        $invoice->forceFill(['outstanding' => $outstanding, 'status' => $outstanding === 0 ? 'PAID' : ($paid > 0 ? 'PARTIAL' : 'UNPAID'), 'revision' => $invoice->revision + 1])->save();
    }

    private function audit(User $actor, Payment $payment, string $event): void
    {
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null, 'source' => 'web', 'module' => 'Billing', 'event' => $event, 'subject_type' => 'payments', 'subject_id' => $payment->id, 'old_values' => '{}', 'new_values' => json_encode($payment->only('receipt_number', 'status'), JSON_THROW_ON_ERROR), 'context' => json_encode(['operator_id' => $payment->operator_id, 'invoice_id' => $payment->invoice_id, 'critical' => true], JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
