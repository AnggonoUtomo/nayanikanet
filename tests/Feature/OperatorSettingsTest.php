<?php

namespace Tests\Feature;

use App\Modules\NusaNet\OperatorManagement\Application\Actions\UpdateOperatorSettings;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\OperatorSettingsValues;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\Contracts\OperatorAccess;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorSetting;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\AuditLog\Application\Queries\AuditLogData;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\TestOperatorAccess;
use Tests\TestCase;

class OperatorSettingsTest extends TestCase
{
    use DatabaseTransactions;

    private User $actor;

    private Operator $operator;

    private TestOperatorAccess $access;

    private OperatorContext $context;

    protected function setUp(): void
    {
        parent::setUp();
        app(SyncPermissionRegistry::class)->execute();
        $this->actor = User::factory()->create();
        $this->operator = Operator::factory()->create(['status' => 'ACTIVE']);
        $this->access = new TestOperatorAccess;
        $this->access->grants[$this->actor->id][$this->operator->id] = 'owner';
        $this->app->instance(OperatorAccess::class, $this->access);
        $this->context = app(ResolveOperatorContext::class)->resolve($this->actor, $this->operator->id);
    }

    private function snapshot(?OperatorContext $context = null): array
    {
        return app(OperatorSettingsValues::class)->read($this->actor, $context ?? $this->context);
    }

    private function payload(string $group, array $values): array
    {
        return ['group' => $group, 'version' => $this->snapshot()['version'], 'values' => $values];
    }

    private function change(string $group, array $values): void
    {
        app(UpdateOperatorSettings::class)->execute($this->actor, $this->context, $this->payload($group, $values));
    }

    public function test_defaults_do_not_write_and_updates_persist_only_to_the_current_operator_with_audit(): void
    {
        $this->assertSame(1, $this->snapshot()['values']['billing.issue_day']);
        $this->assertSame(0, OperatorSetting::count());
        $other = Operator::factory()->create(['status' => 'ACTIVE']);
        $this->access->grants[$this->actor->id][$other->id] = 'owner';
        $b = app(ResolveOperatorContext::class)->resolve($this->actor, $other->id);
        $this->change('billing', ['billing.issue_day' => 3, 'billing.due_day' => 15]);
        $this->assertSame(3, $this->snapshot()['values']['billing.issue_day']);
        $this->assertSame(1, $this->snapshot($b)['values']['billing.issue_day']);
        $this->assertSame(2, OperatorSetting::where('operator_id', $this->operator->id)->count());
        $this->assertSame(0, OperatorSetting::where('operator_id', $other->id)->count());
        $audit = DB::table('audit_logs')->where('event', 'operator.settings.updated')->first();
        $this->assertSame($this->actor->id, $audit->actor_id);
        $this->assertSame($this->actor->id, $audit->effective_actor_id);
        $this->assertSame($this->operator->id, json_decode($audit->context, true)['operator_id']);
        $this->assertSame(3, json_decode($audit->new_values, true)['billing.issue_day']);
        $this->change('billing', ['billing.issue_day' => 3]);
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'operator.settings.updated')->count());
    }

    public function test_profile_name_and_timezone_have_one_source_of_truth(): void
    {
        $this->change('profile', ['profile.name' => '  Nama Baru  ', 'profile.timezone' => 'Asia/Makassar', 'profile.address' => 'Jalan Contoh 1']);
        $this->assertSame('Nama Baru', $this->operator->fresh()->name);
        $this->assertSame('Asia/Makassar', $this->snapshot()['values']['profile.timezone']);
        $this->assertSame(0, OperatorSetting::whereIn('key', ['profile.name', 'profile.timezone'])->count());
        $this->assertSame('Jalan Contoh 1', $this->snapshot()['values']['profile.address']);
        $audit = DB::table('audit_logs')->where('event', 'operator.settings.updated')->first();
        $this->assertSame('Nama Baru', json_decode($audit->new_values, true)['profile.name']);
    }

    public function test_invalid_types_unknown_keys_and_cross_group_input_leave_no_changes(): void
    {
        foreach ([
            ['billing', ['billing.issue_day' => '2']], ['billing', ['billing.issue_day' => true]],
            ['billing', ['billing.issue_day' => 0]], ['billing', ['billing.issue_day' => 29]],
            ['billing', ['billing.issue_day' => 15, 'billing.due_day' => 10]],
            ['billing', ['billing.grace_days' => -1]], ['billing', ['billing.grace_days' => 32]],
            ['billing', ['billing.invoice_prefix' => "INV\nX"]], ['billing', ['router.password' => 'contoh']],
            ['billing', ['network.default_mode' => 'local_connector']],
            ['connection', ['network.default_mode' => 'hotspot']],
            ['methods', ['payment.methods' => ['cash', 'cash']]], ['methods', ['payment.methods' => ['gateway']]],
            ['profile', ['profile.name' => '', 'profile.address' => 'Alamat']],
            ['profile', ['profile.timezone' => 'Invalid/Zone', 'profile.address' => 'Alamat']],
        ] as [$group, $values]) {
            try {
                $this->change($group, $values);
                $this->fail('Pengaturan tidak sah harus ditolak.');
            } catch (ValidationException) {
                $this->assertSame(0, OperatorSetting::count());
            }
        }
        $this->assertSame(0, DB::table('audit_logs')->where('event', 'operator.settings.updated')->count());
    }

    public function test_stale_version_and_audit_failure_rollback_the_whole_change(): void
    {
        $old = $this->payload('billing', ['billing.issue_day' => 2]);
        $this->change('billing', ['billing.due_day' => 20]);
        try {
            app(UpdateOperatorSettings::class)->execute($this->actor, $this->context, $old);
            $this->fail('Versi lama harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('version', $e->errors());
        }
        $this->assertSame(1, $this->snapshot()['values']['billing.issue_day']);
        $this->mock(RecordAudit::class)->shouldReceive('execute')->once()->andThrow(new \RuntimeException('Kegagalan audit uji'));
        try {
            $this->change('profile', ['profile.name' => 'Tidak tersimpan', 'profile.address' => 'Alamat']);
            $this->fail('Audit harus wajib.');
        } catch (\RuntimeException) {
            $this->assertNotSame('Tidak tersimpan', $this->operator->fresh()->name);
        }
        $this->assertSame('', $this->snapshot()['values']['profile.address']);
    }

    public function test_admin_cannot_change_payment_methods_and_revoked_access_is_rechecked(): void
    {
        $this->access->grants[$this->actor->id][$this->operator->id] = 'admin';
        $this->context = app(ResolveOperatorContext::class)->resolve($this->actor, $this->operator->id);
        $this->change('billing', ['billing.due_day' => 20]);
        try {
            $this->change('methods', ['payment.methods' => ['cash']]);
            $this->fail('Admin tidak boleh mengubah metode.');
        } catch (AuthorizationException) {
            $this->assertSame(['cash', 'bank_transfer'], $this->snapshot()['values']['payment.methods']);
        }
        $this->access->grants = [];
        $this->expectException(AuthorizationException::class);
        $this->snapshot();
    }

    public function test_http_workspace_uses_scoped_values_rejects_forged_context_and_clears_between_requests(): void
    {
        $this->actingAs($this->actor)->withSession(['current_operator_id' => $this->operator->id]);
        $this->get('/tenant/settings')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('NusaNet/OperatorManagement/Settings')->where('operator.id', $this->operator->id)
            ->where('settings.canUpdate', true)->where('settings.values', fn ($values) => $values['billing.issue_day'] === 1)->missing('auth.user.password'));
        $this->assertNull(app(RequestOperatorContext::class)->current);
        $this->put('/tenant/settings', $this->payload('connection', ['network.default_mode' => 'secure_tunnel']))->assertSessionHasNoErrors()->assertRedirect('/tenant/settings');
        $this->assertSame('secure_tunnel', $this->snapshot()['values']['network.default_mode']);
        $this->put('/tenant/settings', [...$this->payload('billing', ['billing.issue_day' => 2]), 'operator_id' => (string) Str::ulid()])->assertForbidden();
        $this->get('/tenant/settings?role_key=owner')->assertForbidden();
        $this->withSession(['current_operator_id' => null])->get('/tenant/settings')->assertForbidden();
        $this->assertSame(1, $this->snapshot()['values']['billing.issue_day']);
    }

    public function test_json_cannot_forge_operator_and_rejected_values_are_not_flashed_back(): void
    {
        $this->actingAs($this->actor)->withSession(['current_operator_id' => $this->operator->id]);
        $payload = $this->payload('billing', ['billing.issue_day' => 2]);
        $this->putJson('/tenant/settings', [...$payload, 'operator_id' => (string) Str::ulid()])->assertForbidden();
        $this->put('/tenant/settings', $this->payload('billing', ['router.password' => 'contoh-ditolak']))->assertSessionHasErrors('values');
        $this->assertSame([], session()->getOldInput());
        $this->assertSame(0, OperatorSetting::count());
    }

    public function test_cashier_network_admin_and_stale_role_cannot_read_or_write_settings(): void
    {
        foreach (['cashier', 'network-admin'] as $role) {
            $this->access->grants[$this->actor->id][$this->operator->id] = $role;
            $this->actingAs($this->actor)->withSession(['current_operator_id' => $this->operator->id])->get('/tenant/settings')->assertForbidden();
            $this->put('/tenant/settings', ['group' => 'billing', 'version' => str_repeat('a', 64), 'values' => ['billing.issue_day' => 2]])->assertForbidden();
        }
        $this->assertSame(0, OperatorSetting::count());
    }

    public function test_audit_presentation_names_operator_changes_without_exposing_private_values(): void
    {
        $this->change('profile', ['profile.address' => 'Alamat Privat Uji']);
        $row = DB::table('audit_logs')->where('event', 'operator.settings.updated')->first();
        $row->original_name = $row->effective_name = 'Pelaku Uji';
        $data = app(AuditLogData::class)->for($row, true);
        $this->assertSame('Pengelolaan Operator', $data['module']);
        $this->assertSame('Pengaturan operator diperbarui', $data['event']);
        $this->assertNotEmpty($data['changes']);
        $this->assertStringNotContainsString('Alamat Privat Uji', json_encode($data));
    }

    public function test_old_settings_version_is_rejected_after_values_return_to_original_in_same_second(): void
    {
        $this->freezeTime(function (): void {
            $this->change('billing', ['billing.issue_day' => 2]);
            $old = $this->snapshot()['version'];
            $this->change('billing', ['billing.issue_day' => 3]);
            $this->change('billing', ['billing.issue_day' => 2]);
            $this->assertNotSame($old, $this->snapshot()['version']);
            try {
                app(UpdateOperatorSettings::class)->execute($this->actor, $this->context, ['group' => 'billing', 'version' => $old, 'values' => ['billing.due_day' => 15]]);
                $this->fail('Formulir lama tidak boleh menimpa perubahan.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('version', $e->errors());
            }
        });
    }
}
