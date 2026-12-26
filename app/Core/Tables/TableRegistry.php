<?php

namespace App\Core\Tables;

use App\Core\Modules\ModuleCatalog;
use App\Modules\NusaNet\Billing\Application\Queries\BillingReportsTable;
use App\Modules\NusaNet\Billing\Application\Queries\InvoicesTable;
use App\Modules\NusaNet\Billing\Application\Queries\PaymentsTable;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Invoice;
use App\Modules\NusaNet\Billing\Infrastructure\Persistence\Models\Payment;
use App\Modules\NusaNet\Billing\Policies\BillingReportPolicy;
use App\Modules\NusaNet\CustomerService\Application\Queries\CustomersTable;
use App\Modules\NusaNet\CustomerService\Application\Queries\PackagesTable;
use App\Modules\NusaNet\CustomerService\Application\Queries\SubscriptionsTable;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Customer;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\InternetPackage;
use App\Modules\NusaNet\CustomerService\Infrastructure\Persistence\Models\Subscription;
use App\Modules\NusaNet\LocalConnector\Application\Queries\ConnectorJobsTable;
use App\Modules\NusaNet\LocalConnector\Application\Queries\InstallationsTable;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\Connector;
use App\Modules\NusaNet\LocalConnector\Infrastructure\Persistence\Models\ConnectorJob;
use App\Modules\NusaNet\NetworkConnection\Application\Queries\ConnectionsTable;
use App\Modules\NusaNet\NetworkConnection\Infrastructure\Persistence\Models\NetworkConnection;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\MembershipsTable;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\Operator;
use App\Modules\NusaNet\OperatorManagement\Infrastructure\Persistence\Models\OperatorMembership;
use App\Modules\NusaNet\RouterOperations\Application\Queries\NetworkAccountsTable;
use App\Modules\NusaNet\RouterOperations\Application\Queries\NetworkJobsData;
use App\Modules\NusaNet\RouterOperations\Application\Queries\RoutersTable;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkAccount;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\NetworkJob;
use App\Modules\NusaNet\RouterOperations\Infrastructure\Persistence\Models\Router;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Permission;
use App\Modules\System\AccessControl\Infrastructure\Persistence\Models\Role;
use App\Modules\System\AuditLog\Application\Queries\AuditLogsTable;
use App\Modules\System\AuditLog\Infrastructure\Persistence\Models\AuditLog;
use App\Modules\System\Impersonation\Application\Queries\ImpersonationTable;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\LoginLog\Application\Queries\LoginLogsTable;
use App\Modules\System\LoginLog\Infrastructure\Persistence\Models\LoginLog;
use App\Modules\System\ModuleRegistry\Application\Queries\ModulesTable;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;

class TableRegistry
{
    public const OPERATORS = 'platform.operators';

    public const MODULES = 'system.modules';

    public const IMPERSONATIONS = 'system.impersonations';

    public const AUDIT_LOGS = 'system.audit_logs';

    public const LOGIN_LOGS = 'system.login_logs';

    public const USERS = 'system.users';

    public const ROLES = 'system.roles';

    public const ACCESS_PERMISSIONS = 'system.permissions';

    public const NOTIFICATIONS = 'account.notifications';

    public const PERMISSIONS = ['system.notifications.export', 'system.notifications.bulk_read'];

    public function definition(string $tableId, User $actor): TableDefinition
    {
        if (str_starts_with($tableId, 'tenant.network-jobs.')) {
            return app(NetworkJobsData::class)->definition($actor, $tableId);
        }
        if (str_starts_with($tableId, 'tenant.network-accounts.')) {
            return app(NetworkAccountsTable::class)->definition($actor, $tableId);
        }
        if (str_starts_with($tableId, 'tenant.routers.')) {
            return app(RoutersTable::class)->definition($actor, $tableId);
        }
        if (str_starts_with($tableId, 'tenant.connector-jobs.') || $tableId === 'platform.connector-jobs') {
            return app(ConnectorJobsTable::class)->definition($actor, $tableId);
        }
        if (str_starts_with($tableId, 'tenant.billing-report.')) {
            return app(BillingReportsTable::class)->definition($actor, $tableId);
        }
        if (str_starts_with($tableId, 'tenant.network-connections.') || $tableId === 'platform.network-connections') {
            return app(ConnectionsTable::class)->definition($actor, $tableId);
        }
        if (str_starts_with($tableId, 'tenant.connectors.') || $tableId === 'platform.connectors') {
            return app(InstallationsTable::class)->definition($actor, $tableId);
        }
        if (str_starts_with($tableId, 'tenant.payments.')) {
            return app(PaymentsTable::class)->definition($actor, $tableId);
        }
        if (str_starts_with($tableId, 'tenant.invoices.')) {
            return app(InvoicesTable::class)->definition($actor, $tableId);
        }
        if (str_starts_with($tableId, 'tenant.subscriptions.')) {
            return app(SubscriptionsTable::class)->definition($actor, $tableId);
        }
        if (str_starts_with($tableId, 'tenant.packages.')) {
            return app(PackagesTable::class)->definition($actor, $tableId);
        }
        if (str_starts_with($tableId, 'tenant.customers.')) {
            return app(CustomersTable::class)->definition($actor, $tableId);
        }
        if (str_starts_with($tableId, 'tenant.members.')) {
            return app(MembershipsTable::class)->definition($actor, $tableId);
        }
        if ($tableId === self::OPERATORS) {
            Gate::forUser($actor)->authorize('viewAny', Operator::class);

            return new TableDefinition($tableId, [['key' => 'name', 'label' => 'Operator', 'sortable' => true, 'required' => true], ['key' => 'code', 'label' => 'Kode', 'sortable' => true], ['key' => 'status', 'label' => 'Status', 'sortable' => true], ['key' => 'created_at', 'label' => 'Dibuat', 'sortable' => true]], [['key' => 'status', 'label' => 'Status', 'options' => ['all' => 'Semua status', 'PENDING_ACTIVATION' => 'Menunggu aktivasi', 'ACTIVE' => 'Aktif', 'SUSPENDED' => 'Ditangguhkan', 'CLOSED' => 'Ditutup', 'DRAFT' => 'Draf']]], 'name');
        }
        if ($tableId === self::MODULES) {
            return app(ModulesTable::class)->definition($actor);
        }
        if ($tableId === self::IMPERSONATIONS) {
            return app(ImpersonationTable::class)->definition($actor);
        }
        if ($tableId === self::AUDIT_LOGS) {
            return app(AuditLogsTable::class)->definition($actor);
        }
        if ($tableId === self::LOGIN_LOGS) {
            return app(LoginLogsTable::class)->definition($actor);
        }
        if ($tableId === self::ROLES) {
            Gate::forUser($actor)->authorize('viewAny', Role::class);

            return new TableDefinition($tableId, [
                ['key' => 'name', 'label' => 'Peran', 'sortable' => true, 'required' => true],
                ['key' => 'permissions_count', 'label' => 'Izin', 'sortable' => false],
                ['key' => 'users_count', 'label' => 'Anggota', 'sortable' => false],
                ['key' => 'created_at', 'label' => 'Dibuat', 'sortable' => true],
            ], [], 'name');
        }
        if ($tableId === self::ACCESS_PERMISSIONS) {
            Gate::forUser($actor)->authorize('system.permissions.view');

            return new TableDefinition($tableId, [
                ['key' => 'name', 'label' => 'Kunci izin', 'sortable' => true, 'required' => true],
                ['key' => 'group', 'label' => 'Sumber daya', 'sortable' => false],
                ['key' => 'label', 'label' => 'Tindakan', 'sortable' => false],
                ['key' => 'registered', 'label' => 'Registri kode', 'sortable' => false],
            ], [], 'name');
        }
        if ($tableId === self::USERS) {
            Gate::forUser($actor)->authorize('viewAny', User::class);

            return new TableDefinition($tableId, [
                ['key' => 'name', 'label' => 'Pengguna', 'sortable' => true, 'required' => true],
                ['key' => 'email', 'label' => 'Email', 'sortable' => true],
                ['key' => 'is_active', 'label' => 'Status', 'sortable' => true],
                ['key' => 'created_at', 'label' => 'Dibuat', 'sortable' => true],
            ], [['key' => 'status', 'label' => 'Status', 'options' => ['all' => 'Semua pengguna', 'active' => 'Aktif', 'inactive' => 'Nonaktif', 'deleted' => 'Terhapus']]]);
        }
        abort_unless($tableId === self::NOTIFICATIONS, 404);
        Gate::forUser($actor)->authorize('viewAny', DatabaseNotification::class);

        return new TableDefinition($tableId, [
            ['key' => 'title', 'label' => 'Pemberitahuan', 'sortable' => true, 'required' => true],
            ['key' => 'message', 'label' => 'Pesan', 'sortable' => false],
            ['key' => 'category', 'label' => 'Kategori', 'sortable' => false],
            ['key' => 'read_at', 'label' => 'Status', 'sortable' => true],
            ['key' => 'created_at', 'label' => 'Diterima', 'sortable' => true],
        ], [
            ['key' => 'status', 'label' => 'Status', 'options' => ['all' => 'Semua status', 'unread' => 'Belum dibaca', 'read' => 'Sudah dibaca']],
            ['key' => 'category', 'label' => 'Kategori', 'options' => ['all' => 'Semua kategori', 'info' => 'Informasi', 'success' => 'Berhasil', 'warning' => 'Perhatian']],
        ]);
    }

    public function indexRoute(string $tableId): string
    {
        if (str_starts_with($tableId, 'tenant.network-jobs.')) {
            return 'tenant.network-jobs.index';
        }
        if (str_starts_with($tableId, 'tenant.network-accounts.')) {
            return 'tenant.network-accounts.index';
        }
        if (str_starts_with($tableId, 'tenant.routers.')) {
            return 'tenant.routers.index';
        }
        if (str_starts_with($tableId, 'tenant.connector-jobs.') || $tableId === 'platform.connector-jobs') {
            return $tableId === 'platform.connector-jobs' ? 'platform.connector-jobs.index' : 'tenant.connector-jobs.index';
        }
        if (str_starts_with($tableId, 'tenant.billing-report.')) {
            return 'tenant.billing-report.index';
        }
        if (str_starts_with($tableId, 'tenant.network-connections.') || $tableId === 'platform.network-connections') {
            return $tableId === 'platform.network-connections' ? 'platform.network-connections.index' : 'tenant.network-connections.index';
        }
        if (str_starts_with($tableId, 'tenant.connectors.') || $tableId === 'platform.connectors') {
            return $tableId === 'platform.connectors' ? 'platform.connectors.index' : 'tenant.connectors.index';
        }
        if (str_starts_with($tableId, 'tenant.payments.')) {
            return 'tenant.payments.index';
        }
        if (str_starts_with($tableId, 'tenant.invoices.')) {
            return 'tenant.invoices.index';
        }
        if (str_starts_with($tableId, 'tenant.subscriptions.')) {
            return 'tenant.subscriptions.index';
        }
        if (str_starts_with($tableId, 'tenant.packages.')) {
            return 'tenant.packages.index';
        }
        if (str_starts_with($tableId, 'tenant.customers.')) {
            return 'tenant.customers.index';
        }
        if (str_starts_with($tableId, 'tenant.members.')) {
            return 'tenant.members.index';
        }

        return match ($tableId) {
            self::OPERATORS => 'operators.index', self::MODULES => 'modules.index', self::IMPERSONATIONS => 'impersonation.index', self::AUDIT_LOGS => 'audit-logs.index', self::LOGIN_LOGS => 'login-logs.index', self::NOTIFICATIONS => 'notifications.index', self::USERS => 'users.index', self::ROLES => 'roles.index', self::ACCESS_PERMISSIONS => 'permissions.index', default => abort(404)
        };
    }

    public function subject(string $tableId): string
    {
        if (str_starts_with($tableId, 'tenant.network-jobs.')) {
            return NetworkJob::class;
        }
        if (str_starts_with($tableId, 'tenant.network-accounts.')) {
            return NetworkAccount::class;
        }
        if (str_starts_with($tableId, 'tenant.routers.')) {
            return Router::class;
        }
        if (str_starts_with($tableId, 'tenant.connector-jobs.') || $tableId === 'platform.connector-jobs') {
            return ConnectorJob::class;
        }
        if (str_starts_with($tableId, 'tenant.billing-report.')) {
            return BillingReportPolicy::class;
        }
        if (str_starts_with($tableId, 'tenant.network-connections.') || $tableId === 'platform.network-connections') {
            return NetworkConnection::class;
        }
        if (str_starts_with($tableId, 'tenant.connectors.') || $tableId === 'platform.connectors') {
            return Connector::class;
        }
        if (str_starts_with($tableId, 'tenant.payments.')) {
            return Payment::class;
        }
        if (str_starts_with($tableId, 'tenant.invoices.')) {
            return Invoice::class;
        }
        if (str_starts_with($tableId, 'tenant.subscriptions.')) {
            return Subscription::class;
        }
        if (str_starts_with($tableId, 'tenant.packages.')) {
            return InternetPackage::class;
        }
        if (str_starts_with($tableId, 'tenant.customers.')) {
            return Customer::class;
        }
        if (str_starts_with($tableId, 'tenant.members.')) {
            return OperatorMembership::class;
        }

        return match ($tableId) {
            self::OPERATORS => Operator::class, self::MODULES => ModuleCatalog::class, self::IMPERSONATIONS => ImpersonationSession::class, self::AUDIT_LOGS => AuditLog::class, self::LOGIN_LOGS => LoginLog::class, self::NOTIFICATIONS => DatabaseNotification::class, self::USERS => User::class, self::ROLES => Role::class, self::ACCESS_PERMISSIONS => Permission::class, default => abort(404)
        };
    }
}
