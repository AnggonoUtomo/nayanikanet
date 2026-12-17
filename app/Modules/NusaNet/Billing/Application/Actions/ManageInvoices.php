<?php

namespace App\Modules\NusaNet\Billing\Application\Actions;

use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\CustomerService\Application\Queries\BillableServices;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\BillingConfiguration;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageInvoices
{
    private function input(array $input, bool $generate = false): array
    {
        if (array_diff(array_keys($input), $generate ? ['period', 'mode'] : ['period'])) {
            throw ValidationException::withMessages(['form' => 'Kolom penagihan tidak dikenal.']);
        }

        return validator($input, ['period' => ['required', 'date_format:Y-m', 'regex:/^(20[0-9]{2})-(0[1-9]|1[0-2])$/D'], ...($generate ? ['mode' => 'required|in:draft,publish'] : [])], ['*' => 'Pilih periode Januari 2000–Desember 2099 dan tindakan yang tersedia.'])->validate();
    }

    public function preview(User $actor, OperatorContext $ctx, array $input): array
    {
        Gate::forUser($actor)->authorize('generate', [Invoice::class, $ctx]);
        $data = $this->input($input);
        $period = $data['period'].'-01';
        $services = app(BillableServices::class)->for($actor, $ctx, $period);
        $existing = Invoice::where('operator_id', $ctx->operatorId)->where('period', $period)->pluck('subscription_id')->all();
        $fresh = array_values(array_filter($services, fn ($s) => ! in_array($s['id'], $existing, true)));
        $config = app(BillingConfiguration::class)->read($actor, $ctx);

        return ['period' => $data['period'], 'eligible' => count($services), 'existing' => count($services) - count($fresh), 'new' => count($fresh), 'total' => array_sum(array_column($fresh, 'monthly_price')), 'dates' => $this->dates($period, $config), 'services' => array_map(fn ($s) => [...$s, 'existing' => in_array($s['id'], $existing, true)], $services)];
    }

    private function dates(string $period, array $config): array
    {
        $month = CarbonImmutable::parse($period, $config['profile.timezone']);
        $issue = $month->day($config['billing.issue_day']);
        $due = $month->day($config['billing.due_day']);

        return ['issue_at' => $issue->toDateString(), 'due_at' => $due->toDateString(), 'grace_until' => $due->addDays($config['billing.grace_days'])->toDateString()];
    }

    public function generate(User $actor, OperatorContext $ctx, array $input): array
    {
        $data = $this->input($input, true);

        return DB::transaction(function () use ($actor, $ctx, $data) {
            Gate::forUser($actor)->authorize('generate', [Invoice::class, $ctx]);
            Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('generate', [Invoice::class, $ctx]);
            $period = $data['period'].'-01';
            $config = app(BillingConfiguration::class)->read($actor, $ctx);
            $dates = $this->dates($period, $config);
            $created = 0;
            $skipped = 0;
            foreach (app(BillableServices::class)->for($actor, $ctx, $period) as $service) {
                if (Invoice::where('operator_id', $ctx->operatorId)->where('subscription_id', $service['id'])->where('period', $period)->exists()) {
                    $skipped++;

                    continue;
                }
                DB::table('invoice_sequences')->insertOrIgnore(['operator_id' => $ctx->operatorId, 'period' => $period, 'last_number' => 0]);
                $sequence = DB::table('invoice_sequences')->where('operator_id', $ctx->operatorId)->where('period', $period);
                $next = (int) (clone $sequence)->value('last_number') + 1;
                $sequence->update(['last_number' => $next]);
                $published = $data['mode'] === 'publish';
                $price = $service['monthly_price'];
                $invoice = Invoice::create(['operator_id' => $ctx->operatorId, 'customer_id' => $service['customer_id'], 'subscription_id' => $service['id'], 'period' => $period, 'number' => $config['billing.invoice_prefix'].'/'.str_replace('-', '', $data['period']).'/'.str_pad((string) $next, 6, '0', STR_PAD_LEFT), 'obligation_key' => $service['id'].':'.$data['period'], ...$dates, 'timezone' => $config['profile.timezone'], 'total' => $price, 'outstanding' => $price, 'status' => $published ? ($price === 0 ? 'PAID' : 'UNPAID') : 'DRAFT', 'published_at' => $published ? now() : null, 'snapshot' => [...$service, 'operator_name' => $config['profile.name'], 'operator_address' => $config['profile.address'], 'operator_phone' => $config['profile.phone'], 'footer' => $config['billing.footer']]]);
                DB::table('invoice_items')->insert(['id' => (string) Str::ulid(), 'operator_id' => $ctx->operatorId, 'invoice_id' => $invoice->id, 'position' => 1, 'description' => $service['package_code'].' · '.$service['package_name'].' · '.$service['speed_label'], 'amount' => $price]);
                $this->audit($actor, $invoice, $published ? 'invoice.published' : 'invoice.created');
                $created++;
            }

            return ['created' => $created, 'skipped' => $skipped, 'period' => $data['period']];
        });
    }

    public function transition(User $actor, OperatorContext $ctx, string $id, array $input): Invoice
    {
        if (array_diff(array_keys($input), ['action', 'revision', 'reason'])) {
            throw ValidationException::withMessages(['form' => 'Kolom tagihan tidak dikenal.']);
        }
        if (is_string($input['reason'] ?? null)) {
            $input['reason'] = trim($input['reason']);
        }
        $data = validator($input, ['action' => 'required|in:publish,void', 'revision' => 'required|integer|min:1', 'reason' => 'required|string|min:5|max:500'], ['*' => 'Tindakan, versi dan alasan 5–500 karakter wajib diisi.'])->validate();

        return DB::transaction(function () use ($actor, $ctx, $id, $data) {
            Gate::forUser($actor)->authorize($data['action'], [Invoice::class, $ctx]);
            Operator::whereKey($ctx->operatorId)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize($data['action'], [Invoice::class, $ctx]);
            $invoice = Invoice::where('operator_id', $ctx->operatorId)->lockForUpdate()->findOrFail($id);
            if ($data['action'] === 'publish' && $invoice->published_at && $invoice->status !== 'VOID') {
                return $invoice;
            }
            if ($invoice->revision !== (int) $data['revision']) {
                throw ValidationException::withMessages(['revision' => 'Tagihan telah berubah. Muat ulang rincian.']);
            }
            if ($data['action'] === 'publish') {
                if ($invoice->status !== 'DRAFT') {
                    throw ValidationException::withMessages(['action' => 'Hanya draf dapat diterbitkan.']);
                }
                $invoice->status = $invoice->total === 0 ? 'PAID' : 'UNPAID';
                $invoice->published_at = now();
            } else {
                $hasPayments = Schema::hasTable('payments') && DB::table('payments')->where('operator_id', $ctx->operatorId)->where('invoice_id', $invoice->id)->where('status', 'CONFIRMED')->exists();
                if (! in_array($invoice->status, ['DRAFT', 'UNPAID'], true) || $invoice->outstanding !== $invoice->total || $hasPayments) {
                    throw ValidationException::withMessages(['action' => 'Tagihan tidak dapat dibatalkan: periksa status dan pembayaran terkonfirmasi.']);
                }
                $invoice->status = 'VOID';
                $invoice->outstanding = 0;
                $invoice->void_reason = $data['reason'];
            }
            $invoice->revision++;
            $invoice->save();
            $this->audit($actor, $invoice, $data['action'] === 'publish' ? 'invoice.published' : 'invoice.voided');

            return $invoice;
        });
    }

    private function audit(User $actor, Invoice $invoice, string $event): void
    {
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null, 'source' => 'web', 'module' => 'Billing', 'event' => $event, 'subject_type' => 'invoices', 'subject_id' => $invoice->id, 'old_values' => '{}', 'new_values' => json_encode($invoice->only('number','status'),JSON_THROW_ON_ERROR), 'context' => json_encode(['operator_id' => $invoice->operator_id, 'critical' => true],JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
