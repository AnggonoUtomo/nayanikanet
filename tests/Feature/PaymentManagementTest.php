<?php

namespace Tests\Feature;

use App\Modules\NusaNet\Billing\Application\Actions\ManageInvoices;
use App\Modules\NusaNet\Billing\Application\Actions\ManagePayments;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Payment;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\BillingFixture;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use BillingFixture,DatabaseTransactions;

    private function invoiceFixture(): array
    {
        $f = $this->billingFixture();
        app(ManageInvoices::class)->generate($f['actor'], $f['ctx'], ['period' => '2026-12', 'mode' => 'publish']);

        return [...$f, 'invoice' => Invoice::where('operator_id', $f['op']->id)->firstOrFail()];
    }

    private function input(int $amount = 50000): array
    {
        return ['amount' => $amount, 'method' => 'cash', 'paid_at' => '2026-12-01', 'reference' => '', 'idempotency_key' => (string) Str::uuid()];
    }

    private function invalid(\Closure $callback): void
    {
        try {
            $callback();
            $this->fail('Permintaan wajib ditolak.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
    }

    public function test_partial_full_retry_and_void_preserve_money_and_network(): void
    {
        extract($this->invoiceFixture());
        Http::preventStrayRequests();
        Queue::fake();
        $action = app(ManagePayments::class);
        $input = $this->input();
        $first = $action->confirm($actor, $ctx, $invoice->id, $input);
        $this->assertSame(100000, $invoice->fresh()->outstanding);
        $this->assertSame('PARTIAL', $invoice->fresh()->status);
        $this->assertSame($first->id, $action->confirm($actor, $ctx, $invoice->id, $input)->id);
        $this->invalid(fn () => $action->confirm($actor, $ctx, $invoice->id, [...$input, 'amount' => 1]));
        $this->invalid(fn () => $action->confirm($actor, $ctx, $invoice->id, $this->input(100001)));
        $second = $action->confirm($actor, $ctx, $invoice->id, $this->input(100000));
        $this->assertSame('PAID', $invoice->fresh()->status);
        $this->assertSame(0, $invoice->fresh()->outstanding);
        $action->void($actor, $ctx, $first->id, ['revision' => 1, 'reason' => 'Pembayaran pertama keliru']);
        $this->assertSame('PARTIAL', $invoice->fresh()->status);
        $this->assertSame(50000, $invoice->fresh()->outstanding);
        $this->assertSame('VOIDED', $action->confirm($actor, $ctx, $invoice->id, $input)->status);
        $this->assertSame(2, Payment::count());
        $action->void($actor, $ctx, $second->id, ['revision' => 1, 'reason' => 'Pembayaran kedua keliru']);
        $this->assertSame('UNPAID', $invoice->fresh()->status);
        $this->assertSame(150000, $invoice->fresh()->outstanding);
        $this->assertSame('ACTIVE', $service->fresh()->status);
        Http::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_reference_methods_dates_and_issued_invoice_guards(): void
    {
        extract($this->invoiceFixture());
        $action = app(ManagePayments::class);
        $input = [...$this->input(), 'reference' => ' Transfer-001 '];
        $payment = $action->confirm($actor, $ctx, $invoice->id, $input);
        $this->invalid(fn () => $action->confirm($actor, $ctx, $invoice->id, [...$this->input(), 'reference' => 'transfer-001']));
        $action->void($actor, $ctx, $payment->id, ['revision' => 1, 'reason' => 'Koreksi referensi lokal']);
        $this->invalid(fn () => $action->confirm($actor, $ctx, $invoice->id, [...$this->input(), 'reference' => 'transfer-001']));
        foreach ([['amount' => 1.5], ['amount' => '1e2'], ['amount' => 0], ['paid_at' => '2099-01-01'], ['method' => 'gateway'], ['reference' => ['salah']], ['operator_id' => $op->id]] as $patch) {
            $this->invalid(fn () => $action->confirm($actor, $ctx, $invoice->id, [...$this->input(), ...$patch]));
        }
        OperatorSetting::create(['operator_id' => $op->id, 'key' => 'payment.methods', 'type' => 'string_array', 'value' => ['bank_transfer'], 'updated_by' => $actor->id]);
        $this->invalid(fn () => $action->confirm($actor, $ctx, $invoice->id, $this->input()));
        app(ManageInvoices::class)->generate($actor, $ctx, ['period' => '2027-01', 'mode' => 'draft']);
        $draft = Invoice::where('period', '2027-01-01')->firstOrFail();
        $this->invalid(fn () => $action->confirm($actor, $ctx, $draft->id, [...$this->input(), 'method' => 'bank_transfer']));
    }

    public function test_audit_failure_rolls_back_confirmation_void_and_proof(): void
    {
        Storage::fake('local');
        extract($this->invoiceFixture());
        $action = app(ManagePayments::class);
        $payment = $action->confirm($actor, $ctx, $invoice->id, $this->input());
        $this->mock(RecordAudit::class)->shouldReceive('execute')->andThrow(new \RuntimeException('Audit pembayaran gagal'));
        foreach ([fn () => $action->confirm($actor, $ctx, $invoice->id, [...$this->input(), 'proof' => UploadedFile::fake()->image('bukti.png')]), fn () => $action->void($actor, $ctx, $payment->id, ['revision' => 1, 'reason' => 'Koreksi harus atomik'])] as $write) {
            try {
                $write();
                $this->fail('Audit wajib.');
            } catch (\RuntimeException $e) {
                $this->assertSame('Audit pembayaran gagal', $e->getMessage());
            }
        }
        $this->assertSame(1, Payment::count());
        $this->assertSame('CONFIRMED', $payment->fresh()->status);
        $this->assertSame(100000, $invoice->fresh()->outstanding);
        $this->assertSame([], Storage::disk('local')->allFiles('billing-proofs'));
    }

    public function test_receipt_and_proof_are_scoped_private_and_void_receipt_rejected(): void
    {
        Storage::fake('local');
        extract($this->invoiceFixture());
        $action = app(ManagePayments::class);
        $file = UploadedFile::fake()->image('bukti-rahasia.png');
        $payment = $action->confirm($actor, $ctx, $invoice->id, [...$this->input(), 'proof' => $file]);
        $this->actingAs($actor)->withSession(['current_operator_id' => $op->id]);
        $this->get('/tenant/payments/'.$payment->id)->assertOk()->assertDontSee('billing-proofs')->assertDontSee('bukti-rahasia.png');
        $this->get('/tenant/payments/'.$payment->id.'/proof')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/tenant/payments/'.$payment->id.'/receipt')->assertOk();
        $download = $this->get('/tenant/payments/'.$payment->id.'/receipt?download=1')->assertOk();
        $this->assertStringContainsString('no-store', $download->headers->get('Cache-Control'));
        $foreign = $this->invoiceFixture();
        $this->flushSession();
        $this->actingAs($foreign['actor'])->withSession(['current_operator_id' => $foreign['op']->id]);
        $this->get('/tenant/payments/'.$payment->id.'/proof')->assertNotFound();
        $this->get('/tenant/payments/'.$payment->id.'/receipt')->assertNotFound();
        $action->void($actor, $ctx, $payment->id, ['revision' => 1, 'reason' => 'Pembatalan bukti pengujian']);
        $this->flushSession();
        $this->actingAs($actor)->withSession(['current_operator_id' => $op->id]);
        $this->get('/tenant/payments/'.$payment->id.'/receipt')->assertStatus(409);
    }

    public function test_bad_proofs_reference_zero_and_invoice_void_guard(): void
    {
        Storage::fake('local');
        extract($this->invoiceFixture());
        $action = app(ManagePayments::class);
        foreach ([UploadedFile::fake()->createWithContent('salah.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'), UploadedFile::fake()->create('besar.pdf', 2049, 'application/pdf')] as $proof) {
            $this->invalid(fn () => $action->confirm($actor, $ctx, $invoice->id, [...$this->input(), 'proof' => $proof]));
        }
        $payment = $action->confirm($actor, $ctx, $invoice->id, [...$this->input(), 'reference' => '0']);
        $this->invalid(fn () => $action->confirm($actor, $ctx, $invoice->id, [...$this->input(), 'reference' => '0']));
        $this->invalid(fn () => app(ManageInvoices::class)->transition($actor, $ctx, $invoice->id, ['action' => 'void', 'revision' => $invoice->fresh()->revision, 'reason' => 'Masih ada pembayaran terkonfirmasi']));
        $this->invalid(fn () => $action->void($actor, $ctx, $payment->id, ['revision' => 99, 'reason' => 'Versi lama ditolak']));
        $this->assertSame([], Storage::disk('local')->allFiles('billing-proofs'));
    }

    public function test_http_file_retry_after_full_payment_foreign_invoice_and_revoked_context(): void
    {
        Storage::fake('local');
        extract($this->invoiceFixture());
        $input = [...$this->input(150000), 'proof' => UploadedFile::fake()->image('bukti-http.png')];
        $this->actingAs($actor)->withSession(['current_operator_id' => $op->id]);
        $this->post('/tenant/invoices/'.$invoice->id.'/payments', $input)->assertRedirect();
        $payment = Payment::where('operator_id', $op->id)->firstOrFail();
        $this->post('/tenant/invoices/'.$invoice->id.'/payments', $input)->assertRedirect('/tenant/payments/'.$payment->id);
        $this->assertSame(1, Payment::count());
        $this->assertCount(1, Storage::disk('local')->allFiles('billing-proofs'));
        $this->assertSame('PAID', $invoice->fresh()->status);
        $foreign = $this->invoiceFixture();
        $this->post('/tenant/invoices/'.$foreign['invoice']->id.'/payments', $this->input())->assertNotFound();
        OperatorMembership::where('operator_id', $op->id)->where('user_id', $actor->id)->update(['status' => 'SUSPENDED']);
        $this->expectException(AuthorizationException::class);
        app(ManagePayments::class)->confirm($actor, $ctx, $invoice->id, $this->input());
    }

    public function test_four_roles_and_database_payment_facts(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        extract($this->invoiceFixture());
        $payment = app(ManagePayments::class)->confirm($actor, $ctx, $invoice->id, $this->input());
        foreach (['owner', 'admin', 'cashier', 'network-admin'] as $role) {
            $user = User::factory()->create();
            OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $user->id, 'role_key' => $role, 'status' => 'ACTIVE']);
            $this->flushSession();
            $this->actingAs($user)->withSession(['current_operator_id' => $op->id]);
            $this->get('/tenant/payments')->assertStatus($role === 'network-admin' ? 403 : 200);
            if ($role === 'admin' || $role === 'network-admin') {
                $this->post('/tenant/invoices/'.$invoice->id.'/payments', $this->input())->assertForbidden();
            }
            if ($role !== 'owner') {
                $this->post('/tenant/payments/'.$payment->id.'/void', ['revision' => 1, 'reason' => 'Tidak diberi izin batal'])->assertForbidden();
            }
        }
        foreach ([fn () => DB::table('payments')->where('id', $payment->id)->update(['amount' => 1]), fn () => DB::table('payments')->where('id', $payment->id)->delete()] as $write) {
            try {
                DB::transaction($write);
                $this->fail('Fakta pembayaran wajib dilindungi.');
            } catch (QueryException $e) {
                $this->assertSame('P0001', $e->errorInfo[0]);
            }
        }
    }
}
