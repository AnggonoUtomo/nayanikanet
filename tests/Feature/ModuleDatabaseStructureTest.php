<?php

namespace Tests\Feature;

use App\Modules\System\AccessControl\Application\Queries\PermissionRegistry;
use App\Modules\System\AccessControl\Database\Seeders\AccessControlPermissionSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use ReflectionClass;
use Tests\TestCase;

class ModuleDatabaseStructureTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_baseline_migrations_remain_discoverable_under_their_owners(): void
    {
        $migrator = app('migrator');
        $files = $migrator->getMigrationFiles([database_path('migrations'), ...$migrator->paths()]);

        $this->assertCount(json_decode(file_get_contents(base_path('nusanet.json')), true)['migration_count'], $files);
        $this->assertSame(
            realpath(app_path('Modules/System/AccessControl/database/migrations/0001_01_01_000003_create_permission_tables.php')),
            realpath($files['0001_01_01_000003_create_permission_tables']),
        );
        $this->assertSame(
            realpath(app_path('Core/database/migrations/0001_01_01_000001_create_cache_table.php')),
            realpath($files['0001_01_01_000001_create_cache_table']),
        );
        $this->assertEmpty(glob(database_path('migrations/*.php')));
        foreach ([
            '2026_12_15_000013_create_mail_settings' => 'GlobalSettings',
            '2026_12_15_000014_add_email_verification_requirement_to_users' => 'UserManagement',
        ] as $name => $owner) {
            $this->assertSame(
                realpath(app_path('Modules/System/'.$owner.'/database/migrations/'.$name.'.php')),
                realpath($files[$name]),
            );
        }
        $this->artisan('migrate:status', ['--no-ansi' => true])->assertSuccessful();
    }

    public function test_laravel_default_seeder_dispatches_to_module_seeders_idempotently(): void
    {
        $existingUsers = DB::table('users')->count();
        $this->assertSame(
            realpath(app_path('Modules/System/AccessControl/database/seeders/AccessControlPermissionSeeder.php')),
            (new ReflectionClass(AccessControlPermissionSeeder::class))->getFileName(),
        );
        $this->assertSame(
            realpath(app_path('Core/database/seeders/DatabaseSeeder.php')),
            (new ReflectionClass(DatabaseSeeder::class))->getFileName(),
        );
        $this->assertEmpty(glob(database_path('seeders/*.php')));
        $this->artisan('db:seed', ['--no-interaction' => true])->assertSuccessful();
        $before = [DB::table('roles')->count(), DB::table('permissions')->count(), DB::table('role_has_permissions')->count(), DB::table('users')->count()];
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($existingUsers, $before[3]);
        foreach (['super-system', 'super-admin'] as $role) {
            $this->assertSame(1, DB::table('roles')->where('name', $role)->where('guard_name', 'web')->count());
        }
        $registered = array_keys(app(PermissionRegistry::class)->definitions());
        $this->assertEmpty(array_diff($registered, DB::table('permissions')->where('guard_name', 'web')->pluck('name')->all()));
        $this->assertSame($before, [DB::table('roles')->count(), DB::table('permissions')->count(), DB::table('role_has_permissions')->count(), DB::table('users')->count()]);
    }
}
