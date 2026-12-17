<?php

namespace Tests\Feature;

use App\Modules\NusaNet\CustomerService\Application\Actions\ManageCustomer;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageInternetPackage;
use App\Modules\NusaNet\CustomerService\Application\Actions\ManageServiceLocation;
use App\Modules\NusaNet\CustomerService\Application\Queries\CatalogReferences;
use App\Modules\NusaNet\CustomerService\Application\Queries\PackagePriceSnapshot;
use App\Modules\NusaNet\CustomerService\Application\Queries\PackagesTable;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\InternetPackage;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\ServiceLocation;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\RequestOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\System\AccessControl\Application\Actions\SyncPermissionRegistry;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServiceCatalogTest extends TestCase
{
    use DatabaseTransactions;

    private function member(string $role = 'owner'): array
    {
        $op = Operator::factory()->create(['status' => 'ACTIVE']);
        $actor = User::factory()->create();
        $membership = OperatorMembership::create(['operator_id' => $op->id, 'user_id' => $actor->id, 'role_key' => 'owner', 'status' => 'ACTIVE']);
        $ctx = app(ResolveOperatorContext::class)->resolve($actor, $op->id);
        $customer = app(ManageCustomer::class)->create($actor, $ctx, ['number' => 'PLG-001', 'name' => 'Pelanggan contoh', 'phone' => '081234567890', 'notes' => '', 'status' => 'ACTIVE']);
        $membership->update(['role_key' => $role]);
        $ctx = app(ResolveOperatorContext::class)->resolve($actor, $op->id);

        return [$actor, $ctx, $customer];
    }

    private function packageInput(): array
    {
        return ['code' => 'net-20', 'name' => 'Internet Rumah', 'speed_label' => '20 Mbps', 'monthly_price' => '150000', 'active' => true, 'description' => 'Contoh lokal'];
    }

    private function invalid(\Closure $callback, string $field): void
    {
        try {
            $callback();
            $this->fail('Masukan tidak sah harus ditolak: '.$field);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    public function test_multiple_locations_edit_version_delete_and_customer_history(): void
    {
        [$actor, $ctx, $customer] = $this->member();
        $action = app(ManageServiceLocation::class);
        $first = $action->create($actor, $ctx, $customer->id, ['address' => 'Jalan Contoh 1', 'notes' => 'Pintu samping']);
        $second = $action->create($actor, $ctx, $customer->id, ['address' => 'Jalan Contoh 2', 'notes' => '']);
        $this->assertSame(2, ServiceLocation::where('customer_id', $customer->id)->count());
        $action->update($actor, $ctx, $customer->id, $first->id, ['address' => 'Jalan Baru 1', 'notes' => '', 'revision' => 1]);
        $this->assertSame('Jalan Baru 1', $first->fresh()->address);
        $this->invalid(fn () => $action->update($actor, $ctx, $customer->id, $first->id, ['address' => 'Versi lama', 'notes' => '', 'revision' => 1]), 'revision');
        $action->delete($actor, $ctx, $customer->id, $second->id, ['revision' => 1, 'confirmation' => true]);
        $this->assertSoftDeleted('service_locations', ['id' => $second->id]);
        $action->delete($actor, $ctx, $customer->id, $first->id, ['revision' => 2, 'confirmation' => true]);
        $this->invalid(fn () => app(ManageCustomer::class)->delete($actor, $ctx, $customer->id, ['revision' => 1, 'confirmation' => true]), 'customer');
    }

    public function test_integer_money_unique_codes_snapshot_and_deactivation_keeps_snapshot(): void
    {
        [$actor, $ctx] = $this->member();
        $action = app(ManageInternetPackage::class);
        $package = $action->create($actor, $ctx, $this->packageInput());
        $this->assertSame('NET-20', $package->code);
        $this->assertSame(150000, $package->monthly_price);
        $this->invalid(fn () => $action->create($actor, $ctx, $this->packageInput()), 'code');
        foreach ([-1, 1.5, 150000.0, '150000.00', '1e5', '1,500', '1000000000000', true] as $bad) {
            $this->invalid(fn () => $action->create($actor, $ctx, [...$this->packageInput(), 'code' => 'OTHER', 'monthly_price' => $bad]), 'monthly_price');
        }
        $snapshot = app(PackagePriceSnapshot::class)->for($actor, $ctx, $package->id);
        $action->update($actor, $ctx, $package->id, [...$this->packageInput(), 'monthly_price' => '175000', 'revision' => 1]);
        $this->assertSame(150000, $snapshot['monthly_price']);
        $this->assertSame(175000, $package->fresh()->monthly_price);
        $action->update($actor, $ctx, $package->id, [...$this->packageInput(), 'active' => false, 'revision' => 2]);
        $this->assertFalse($package->fresh()->active);
        $this->assertSame(150000, $snapshot['monthly_price']);
        $this->invalid(fn () => app(PackagePriceSnapshot::class)->for($actor, $ctx, $package->id), 'package_id');
    }

    public function test_four_roles_scoped_routes_navigation_and_saved_views(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        [$owner, $ctx, $customer] = $this->member();
        $package = app(ManageInternetPackage::class)->create($owner, $ctx, $this->packageInput());
        $location = app(ManageServiceLocation::class)->create($owner, $ctx, $customer->id, ['address' => 'Alamat contoh', 'notes' => '']);
        foreach (['owner', 'admin', 'cashier', 'network-admin'] as $role) {
            [$actor, $otherCtx, $otherCustomer] = $this->member($role);
            $this->flushSession();
            $this->actingAs($actor)->withSession(['current_operator_id' => $otherCtx->operatorId]);
            $response = $this->get('/tenant/packages');
            if (in_array($role, ['owner', 'admin'])) {
                $response->assertOk()->assertInertia(fn (Assert $page) => $page->where('table.meta.total', 0)->where('auth.permissions', fn ($p) => collect($p)->contains('tenant.packages.update') && collect($p)->contains('tenant.locations.create')));
                $this->put('/tenant/packages/'.$package->id, [...$this->packageInput(), 'revision' => 1])->assertNotFound();
                $this->post('/tenant/customers/'.$customer->id.'/locations', ['address' => 'Asing'])->assertNotFound();
                $this->put('/tenant/customers/'.$otherCustomer->id.'/locations/'.$location->id, ['address' => 'Asing', 'revision' => 1])->assertNotFound();
                $this->delete('/tenant/customers/'.$otherCustomer->id.'/locations/'.$location->id, ['revision' => 1, 'confirmation' => true])->assertNotFound();
                $this->post('/tenant/packages', [...$this->packageInput(), 'operator_id' => $ctx->operatorId])->assertForbidden();
                $this->post('/account/tables/tenant.packages.'.$ctx->operatorId.'/views', ['name' => 'Asing', 'definition' => [], 'is_default' => false])->assertForbidden();
            } else {
                $response->assertForbidden();
                $this->post('/tenant/packages', $this->packageInput())->assertForbidden();
                $this->post('/tenant/customers/'.$otherCustomer->id.'/locations', ['address' => 'Asing'])->assertForbidden();
                $this->get('/tenant')->assertOk()->assertInertia(fn (Assert $page) => $page->where('auth.permissions', fn ($p) => ! collect($p)->contains('tenant.packages.view') && ! collect($p)->contains('tenant.locations.view')));
            }
        }
    }

    public function test_database_foreign_tenant_unique_and_price_constraints(): void
    {
        [$actor, $ctx, $customer] = $this->member();
        [, $otherCtx] = $this->member();
        try {
            DB::transaction(fn () => ServiceLocation::create(['operator_id' => $otherCtx->operatorId, 'customer_id' => $customer->id, 'address' => 'Asing']));
            $this->fail('Kunci asing lintas operator harus ditolak DB.');
        } catch (QueryException $e) {
            $this->assertSame('23503', $e->errorInfo[0]);
        }
        $package = app(ManageInternetPackage::class)->create($actor, $ctx, $this->packageInput());
        foreach ([['monthly_price' => -1], ['monthly_price' => 1000000000000]] as $patch) {
            try {
                DB::transaction(fn () => DB::table('internet_packages')->where('id', $package->id)->update($patch));
                $this->fail('Batas nominal harus dilindungi DB.');
            } catch (QueryException $e) {
                $this->assertSame('23514', $e->errorInfo[0]);
            }
        }
        try {
            DB::transaction(fn () => InternetPackage::create(['operator_id' => $ctx->operatorId, ...$this->packageInput(), 'code' => $package->code]));
            $this->fail('Kode duplikat harus ditolak DB.');
        } catch (QueryException $e) {
            $this->assertSame('23505', $e->errorInfo[0]);
        }
    }

    public function test_package_status_versions_boundaries_and_operator_uniqueness(): void
    {
        [$actor, $ctx] = $this->member();
        [$other, $otherCtx] = $this->member();
        $action = app(ManageInternetPackage::class);
        $item = $action->create($actor, $ctx, [...$this->packageInput(), 'monthly_price' => '0']);
        $this->assertSame(0, $item->monthly_price);
        $this->assertNotNull($action->create($other, $otherCtx, $this->packageInput()));
        $action->update($actor, $ctx, $item->id, [...$this->packageInput(), 'monthly_price' => '999999999999', 'active' => false, 'revision' => 1]);
        $this->assertSame(999999999999, $item->fresh()->monthly_price);
        $this->invalid(fn () => app(PackagePriceSnapshot::class)->for($actor, $ctx, $item->id), 'package_id');
        $this->invalid(fn () => $action->update($actor, $ctx, $item->id, [...$this->packageInput(), 'revision' => 1]), 'revision');
        $action->update($actor, $ctx, $item->id, [...$this->packageInput(), 'active' => true, 'revision' => 2]);
        $this->assertTrue($item->fresh()->active);
    }

    public function test_archived_customer_location_references_and_validation(): void
    {
        [$actor, $ctx, $customer] = $this->member();
        $action = app(ManageServiceLocation::class);
        $this->invalid(fn () => $action->create($actor, $ctx, $customer->id, ['address' => ' ', 'notes' => '']), 'address');
        $this->invalid(fn () => $action->create($actor, $ctx, $customer->id, ['address' => 'Alamat', 'customer_id' => $customer->id]), 'form');
        $location = $action->create($actor, $ctx, $customer->id, ['address' => 'Alamat contoh', 'notes' => '']);
        $this->mock(CatalogReferences::class)->shouldReceive('locationInUse')->once()->andReturn(true);
        $this->invalid(fn () => $action->delete($actor, $ctx, $customer->id, $location->id, ['revision' => 1, 'confirmation' => true]), 'location');
        $customer->update(['status' => 'ARCHIVED']);
        $this->invalid(fn () => $action->create($actor, $ctx, $customer->id, ['address' => 'Alamat baru']), 'form');
        $this->invalid(fn () => $action->update($actor, $ctx, $customer->id, $location->id, ['address' => 'Alamat baru', 'revision' => 1]), 'form');
        $this->assertSame('Alamat contoh', $location->fresh()->address);
    }

    public function test_audit_redacts_free_text_and_failure_rolls_back_both_resources(): void
    {
        [$actor, $ctx, $customer] = $this->member();
        $package = app(ManageInternetPackage::class)->create($actor, $ctx, [...$this->packageInput(), 'description' => 'DESKRIPSI-PRIVAT']);
        app(ManageServiceLocation::class)->create($actor, $ctx, $customer->id, ['address' => 'ALAMAT-PRIVAT', 'notes' => 'CATATAN-PRIVAT']);
        $audit = DB::table('audit_logs')->where('module', 'CustomerService')->where('actor_id', $actor->id)->get()->toJson();
        foreach (['DESKRIPSI-PRIVAT', 'ALAMAT-PRIVAT', 'CATATAN-PRIVAT'] as $secret) {
            $this->assertStringNotContainsString($secret, $audit);
        }
        $this->mock(RecordAudit::class)->shouldReceive('execute')->andThrow(new \RuntimeException('Audit gagal'));
        foreach ([fn () => app(ManageInternetPackage::class)->update($actor, $ctx, $package->id, [...$this->packageInput(), 'monthly_price' => 180000, 'revision' => 1]), fn () => app(ManageServiceLocation::class)->create($actor, $ctx, $customer->id, ['address' => 'Gagal disimpan'])] as $write) {
            try {
                $write();
                $this->fail('Kegagalan audit harus menggagalkan perubahan.');
            } catch (\RuntimeException $e) {
                $this->assertSame('Audit gagal', $e->getMessage());
            }
        }
        $this->assertSame(150000, $package->fresh()->monthly_price);
        $this->assertSame(1, ServiceLocation::where('customer_id', $customer->id)->count());
    }

    public function test_revoked_membership_rejects_stale_context(): void
    {
        [$actor, $ctx] = $this->member();
        OperatorMembership::where('user_id', $actor->id)->update(['status' => 'SUSPENDED']);
        $this->expectException(AuthorizationException::class);
        app(ManageInternetPackage::class)->create($actor, $ctx, $this->packageInput());
    }

    public function test_package_table_search_status_and_location_response_are_operator_scoped(): void
    {
        app(SyncPermissionRegistry::class)->execute();
        [$actor, $ctx, $customer] = $this->member();
        [$other, $otherCtx] = $this->member();
        app(ManageInternetPackage::class)->create($actor, $ctx, $this->packageInput());
        app(ManageInternetPackage::class)->create($actor, $ctx, [...$this->packageInput(), 'code' => 'OTHER', 'active' => false]);
        app(ManageInternetPackage::class)->create($other, $otherCtx, $this->packageInput());
        app(ManageServiceLocation::class)->create($actor, $ctx, $customer->id, ['address' => 'Alamat milik operator']);
        $this->actingAs($actor)->withSession(['current_operator_id' => $ctx->operatorId]);
        $this->get('/tenant/packages?search=NET&filters[status]=active')->assertOk()->assertInertia(fn (Assert $page) => $page->where('table.meta.total', 1)->where('table.data.0.monthly_price', 150000));
        $this->get('/tenant/customers/'.$customer->id)->assertOk()->assertInertia(fn (Assert $page) => $page->has('locations', 1)->where('locations.0.address', 'Alamat milik operator'));
    }

    public function test_used_package_deactivation_keeps_existing_service_and_price_copy(): void
    {
        [$actor, $ctx, $customer] = $this->member();
        $package = app(ManageInternetPackage::class)->create($actor, $ctx, $this->packageInput());
        $location = app(ManageServiceLocation::class)->create($actor, $ctx, $customer->id, ['address' => 'Alamat contoh']);
        // Tabel sementara hanya pada koneksi pengujian; belum ada modul langganan nyata.
        DB::statement('CREATE TEMPORARY TABLE subscriptions (operator_id varchar(26), package_id varchar(26), location_id varchar(26), status varchar(20), monthly_price bigint) ON COMMIT DROP');
        DB::table('subscriptions')->insert(['operator_id' => $ctx->operatorId, 'package_id' => $package->id, 'location_id' => $location->id, 'status' => 'ACTIVE', 'monthly_price' => 150000]);
        Schema::shouldReceive('hasTable')->with('subscriptions')->andReturn(true);
        $this->assertTrue(app(CatalogReferences::class)->packageInUse($package));
        $this->assertTrue(app(CatalogReferences::class)->locationInUse($location));
        app(RequestOperatorContext::class)->current = $ctx;
        $query = app(PackagesTable::class)->query($actor, ['search' => '', 'filters' => ['status' => 'all'], 'sort' => 'code', 'direction' => 'asc']);
        $this->assertTrue((bool) $query->firstOrFail()->in_use);
        app(ManageInternetPackage::class)->update($actor, $ctx, $package->id, [...$this->packageInput(), 'monthly_price' => 185000, 'active' => false, 'revision' => 1]);
        $service = DB::table('subscriptions')->first();
        $this->assertSame('ACTIVE', $service->status);
        $this->assertSame(150000, $service->monthly_price);
        $this->assertFalse($package->fresh()->active);
        $this->invalid(fn () => app(PackagePriceSnapshot::class)->for($actor, $ctx, $package->id), 'package_id');
        $this->invalid(fn () => app(ManageServiceLocation::class)->delete($actor, $ctx, $customer->id, $location->id, ['revision' => 1, 'confirmation' => true]), 'location');
    }
}
