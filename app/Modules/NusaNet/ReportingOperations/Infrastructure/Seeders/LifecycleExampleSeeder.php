<?php

namespace App\Modules\NusaNet\ReportingOperations\Infrastructure\Seeders;

use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Application\Actions\ManagePayments;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Payment;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageInternetPackage;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageServiceLocation;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageSubscription;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\InternetPackage;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\ServiceLocation;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Subscription;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\BillingConfiguration;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use LogicException;

class LifecycleExampleSeeder extends Seeder
{
    private const OPERATOR = 'LATIHAN-NUSANET';

    private const SCENARIO = 'TASK-NN-DEMO-001/v1';

    private const EVENT = 'training.lifecycle.completed';

    private const BUSINESS_TABLES = ['customers', 'service_locations', 'internet_packages', 'subscriptions', 'invoices', 'invoice_items', 'payments', 'invoice_sequences', 'receipt_sequences'];

    private const NON_TRAINING_TABLES = ['customer_imports', 'customer_accounts', 'network_connections', 'connection_events', 'connection_verifications', 'connection_switches', 'tunnel_provisions', 'direct_provisions', 'connector_pairing_tokens', 'connectors', 'connector_jobs', 'routers', 'router_read_jobs', 'router_observations', 'network_accounts', 'network_jobs', 'network_decisions', 'network_write_access', 'pilot_reviews'];

    /** Tidak dipanggil DatabaseSeeder; penegasan wajib diberikan melalui perintah pelatihan. */
    public function run(string $operatorCode = '', bool $confirmed = false): array
    {
        if (! app()->environment(['local', 'testing']) || ! app()->runningInConsole()) {
            throw new LogicException('Pengisi contoh hanya untuk terminal pada lingkungan lokal/testing yang terpisah dari produksi.');
        }
        if (! $confirmed) {
            throw new LogicException('Tambahkan --confirm-training setelah memastikan basis data ini khusus pelatihan.');
        }
        if ($operatorCode !== self::OPERATOR) {
            throw new LogicException('Pengisi contoh hanya menerima operator LATIHAN-NUSANET.');
        }

        return DB::transaction(function () use ($operatorCode): array {
            $operator = Operator::where('code', $operatorCode)->lockForUpdate()->first();
            if (! $operator || $operator->status !== 'ACTIVE') {
                throw new LogicException('Buat dan aktifkan operator LATIHAN-NUSANET melalui aplikasi terlebih dahulu.');
            }
            $actor = OperatorMembership::activeOwners($operator->id)->orderBy('id')->first()?->user;
            if (! $actor) {
                throw new LogicException('Operator latihan memerlukan Owner aktif dan terverifikasi melalui alur akun yang sudah ada.');
            }
            $ctx = app(ResolveOperatorContext::class)->resolve($actor, $operator->id);
            $this->authorize($actor, $ctx);
            $this->requireEmpty($operator->id, self::NON_TRAINING_TABLES);
            $completed = DB::table('audit_logs')->where('event', self::EVENT)
                ->whereRaw("context::jsonb ->> 'operator_id' = ?", [$operator->id])->get();
            if ($completed->isNotEmpty()) {
                $record = json_decode($completed->first()->context, true, flags: JSON_THROW_ON_ERROR);
                if ($completed->count() !== 1 || ($record['scenario'] ?? null) !== self::SCENARIO
                    || ! hash_equals($record['fingerprint'] ?? '', $this->fingerprint($operator->id))) {
                    throw new LogicException('Data contoh telah berubah atau tidak cocok; tidak ada data yang ditimpa. Gunakan salinan pelatihan baru.');
                }

                return $this->result($operator->id, true);
            }

            $this->requireEmpty($operator->id, self::BUSINESS_TABLES);
            $config = app(BillingConfiguration::class)->read($actor, $ctx);
            if (! in_array('cash', $config['payment.methods'], true)) {
                throw new LogicException('Contoh memerlukan metode Tunai pada operator latihan. Atur melalui Pengaturan Operator; pengisi tidak mengubah pengaturan.');
            }
            $date = CarbonImmutable::now($operator->timezone);
            $period = $date->format('Y-m');
            $customer = app(ManageCustomer::class)->create($actor, $ctx, [
                'number' => 'LATIHAN-001', 'name' => 'Siti Pelanggan Latihan', 'phone' => '080000000001',
                'notes' => 'Data fiktif pelatihan '.self::SCENARIO.'. Bukan pelanggan nyata. Semua perubahan status jaringan di sini hanya administratif.', 'status' => 'ACTIVE',
            ]);
            $location = app(ManageServiceLocation::class)->create($actor, $ctx, $customer->id, [
                'address' => 'Jalan Pelatihan Fiktif Nomor 1', 'notes' => 'Alamat contoh untuk pembinaan; bukan lokasi pemasangan nyata.',
            ]);
            $package = app(ManageInternetPackage::class)->create($actor, $ctx, [
                'code' => 'LATIHAN-20', 'name' => 'Paket Latihan 20 Mbps', 'speed_label' => '20 Mbps', 'monthly_price' => 150000, 'active' => true,
            ]);
            $service = app(ManageSubscription::class)->create($actor, $ctx, [
                'customer_id' => $customer->id, 'location_id' => $location->id, 'package_id' => $package->id,
                'billing_start_at' => $date->startOfMonth()->toDateString(), 'request_key' => '934aa80d-0fd8-4ab4-af13-dc3905c22db1',
            ]);
            $this->status($actor, $ctx, $service, 'ACTIVE', 'Latihan 1: aktivasi administratif; belum mengubah router.');
            app(ManageInvoices::class)->generate($actor, $ctx, ['period' => $period, 'mode' => 'draft']);
            $invoice = Invoice::where('operator_id', $operator->id)->where('subscription_id', $service->id)->sole();
            app(ManageInvoices::class)->transition($actor, $ctx, $invoice->id, [
                'action' => 'publish', 'revision' => $invoice->revision, 'reason' => 'Latihan 2: draf diperiksa dan tagihan diterbitkan.',
            ]);
            $this->pay($actor, $ctx, $invoice, 100000, $date, 'LATIHAN-CICILAN', '934aa80d-0fd8-4ab4-af13-dc3905c22db2');
            $this->status($actor, $ctx, $service, 'SUSPENDED', 'Latihan 3: pelanggan meminta jeda; penangguhan administratif manual tanpa operasi router.');
            $this->pay($actor, $ctx, $invoice, 50000, $date, 'LATIHAN-PELUNASAN', '934aa80d-0fd8-4ab4-af13-dc3905c22db3');
            if ($service->fresh()->status !== 'SUSPENDED') {
                throw new LogicException('Pembayaran tidak boleh otomatis memulihkan langganan; seluruh contoh dibatalkan.');
            }
            $this->status($actor, $ctx, $service, 'ACTIVE', 'Latihan 4: pengaktifan kembali administratif oleh petugas, terpisah dari pembayaran.');
            $this->status($actor, $ctx, $service, 'TERMINATED', 'Latihan 5: pelanggan fiktif meminta berhenti berlangganan.');
            app(ManageCustomer::class)->update($actor, $ctx, $customer->id, [
                'number' => $customer->customer_number, ...$customer->only('name', 'phone', 'notes'), 'status' => 'ARCHIVED', 'revision' => $customer->revision,
            ]);
            app(RecordAudit::class)->execute([
                'id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null,
                'source' => 'console', 'module' => 'ReportingOperations', 'event' => self::EVENT, 'subject_type' => 'customers', 'subject_id' => $customer->id,
                'old_values' => '{}', 'new_values' => json_encode(['status' => 'ARCHIVED', 'training' => true], JSON_THROW_ON_ERROR),
                'context' => json_encode(['operator_id' => $operator->id, 'critical' => true, 'scenario' => self::SCENARIO, 'fingerprint' => $this->fingerprint($operator->id)], JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);

            return $this->result($operator->id, false);
        });
    }

    private function authorize(User $actor, OperatorContext $ctx): void
    {
        foreach ([Customer::class => ['create', 'update'], ServiceLocation::class => ['create'], InternetPackage::class => ['create'],
            Subscription::class => ['create', 'changeStatus'], Invoice::class => ['generate', 'publish'], Payment::class => ['create']] as $model => $abilities) {
            foreach ($abilities as $ability) {
                Gate::forUser($actor)->authorize($ability, [$model, $ctx]);
            }
        }
    }

    private function requireEmpty(string $operatorId, array $tables): void
    {
        foreach ($tables as $table) {
            if (DB::table($table)->where('operator_id', $operatorId)->exists()) {
                throw new LogicException('Operator latihan sudah berisi data bisnis/jaringan atau contoh tidak lengkap. Gunakan operator LATIHAN-NUSANET kosong pada salinan pelatihan; tidak ada data yang ditimpa.');
            }
        }
    }

    private function status(User $actor, OperatorContext $ctx, Subscription $service, string $status, string $reason): void
    {
        $service->refresh();
        app(ManageSubscription::class)->changeStatus($actor, $ctx, $service->id, ['status' => $status, 'revision' => $service->revision, 'reason' => $reason]);
    }

    private function pay(User $actor, OperatorContext $ctx, Invoice $invoice, int $amount, CarbonImmutable $date, string $reference, string $key): void
    {
        app(ManagePayments::class)->confirm($actor, $ctx, $invoice->id, [
            'amount' => $amount, 'method' => 'cash', 'paid_at' => $date->toDateString(), 'reference' => $reference, 'idempotency_key' => $key,
        ]);
    }

    private function fingerprint(string $operatorId): string
    {
        $rows = [];
        foreach (self::BUSINESS_TABLES as $table) {
            $order = in_array($table, ['invoice_sequences', 'receipt_sequences'], true) ? 'period' : 'id';
            $rows[$table] = DB::table($table)->where('operator_id', $operatorId)->orderBy($order)->get()->all();
        }

        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    }

    private function result(string $operatorId, bool $reused): array
    {
        $customer = Customer::where('operator_id', $operatorId)->where('customer_number', 'LATIHAN-001')->sole();
        $service = Subscription::where('operator_id', $operatorId)->where('customer_id', $customer->id)->sole();
        $invoice = Invoice::where('operator_id', $operatorId)->where('subscription_id', $service->id)->sole();

        return ['reused' => $reused, 'customer_id' => $customer->id, 'subscription_id' => $service->id, 'invoice_id' => $invoice->id,
            'period' => $invoice->period->format('Y-m'), 'total' => $invoice->total, 'outstanding' => $invoice->outstanding,
            'invoice_number' => $invoice->number, 'receipts' => Payment::where('operator_id', $operatorId)->where('invoice_id', $invoice->id)->orderBy('id')->pluck('receipt_number')->all()];
    }
}
