<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['routers', 'router_read_jobs'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->ulid('direct_provision_id')->nullable();
                $t->unsignedInteger('direct_revision')->nullable();
            });
            DB::statement('ALTER TABLE '.$table.' ADD FOREIGN KEY (operator_id,network_connection_id,direct_provision_id) REFERENCES direct_provisions(operator_id,network_connection_id,id)');
            // Ganti hanya kendala daftar transport; kendala revisi dan riwayat tetap aktif.
            $constraints = DB::select("SELECT conname FROM pg_constraint WHERE conrelid = ?::regclass AND contype='c' AND pg_get_constraintdef(oid) LIKE '%local_connector%' AND pg_get_constraintdef(oid) LIKE '%secure_tunnel%'", [$table]);
            if (count($constraints) !== 1) {
                throw new LogicException('Kendala transport tidak sesuai dasar migrasi.');
            }
            DB::statement('ALTER TABLE '.$table.' DROP CONSTRAINT "'.str_replace('"', '""', $constraints[0]->conname).'"');
            $connectorRevision = $table === 'router_read_jobs' ? ' AND connector_revision IS NOT NULL' : '';
            $noConnectorRevision = $table === 'router_read_jobs' ? ' AND connector_revision IS NULL' : '';
            DB::statement('ALTER TABLE '.$table.' ADD CONSTRAINT '.$table."_transport_binding CHECK (
                (transport='local_connector' AND connector_id IS NOT NULL $connectorRevision AND tunnel_provision_id IS NULL AND tunnel_revision IS NULL AND direct_provision_id IS NULL AND direct_revision IS NULL)
                OR (transport='secure_tunnel' AND connector_id IS NULL $noConnectorRevision AND tunnel_provision_id IS NOT NULL AND tunnel_revision IS NOT NULL AND tunnel_revision > 0 AND direct_provision_id IS NULL AND direct_revision IS NULL)
                OR (transport='direct_api_ssl' AND connector_id IS NULL $noConnectorRevision AND tunnel_provision_id IS NULL AND tunnel_revision IS NULL AND direct_provision_id IS NOT NULL AND direct_revision IS NOT NULL AND direct_revision > 0))");
        }
        DB::statement('CREATE UNIQUE INDEX router_one_direct_target ON routers(direct_provision_id) WHERE direct_provision_id IS NOT NULL');
        DB::unprepared(<<<'SQL'
CREATE FUNCTION router_direct_binding_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF (NEW.direct_provision_id,NEW.direct_revision) IS DISTINCT FROM (OLD.direct_provision_id,OLD.direct_revision) THEN
  RAISE EXCEPTION 'Binding langsung tugas/router tetap';
 END IF;
 RETURN NEW;
END; $$;
CREATE TRIGGER router_direct_job_guard BEFORE UPDATE ON router_read_jobs FOR EACH ROW EXECUTE FUNCTION router_direct_binding_guard();
CREATE TRIGGER router_direct_router_guard BEFORE UPDATE ON routers FOR EACH ROW EXECUTE FUNCTION router_direct_binding_guard();
SQL);
    }

    public function down(): void
    {
        throw new LogicException('Pemulihan transport berisi riwayat memerlukan cadangan yang disetujui.');
    }
};
