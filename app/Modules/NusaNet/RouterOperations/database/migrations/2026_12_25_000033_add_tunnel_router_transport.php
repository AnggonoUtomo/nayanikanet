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
                $t->string('transport', 30)->default('local_connector');
                $t->ulid('tunnel_provision_id')->nullable();
                $t->unsignedInteger('tunnel_revision')->nullable();
            });
            // Melepas NOT NULL tidak mengubah nilai/baris historis.
            DB::statement('ALTER TABLE '.$table.' ALTER COLUMN connector_id DROP NOT NULL');
            DB::statement('ALTER TABLE '.$table.' ADD FOREIGN KEY (operator_id,network_connection_id,tunnel_provision_id) REFERENCES tunnel_provisions(operator_id,network_connection_id,id)');
        }
        DB::statement('ALTER TABLE router_read_jobs ALTER COLUMN connector_revision DROP NOT NULL');
        DB::statement("ALTER TABLE routers ADD CHECK ((transport='local_connector' AND connector_id IS NOT NULL AND tunnel_provision_id IS NULL AND tunnel_revision IS NULL) OR (transport='secure_tunnel' AND connector_id IS NULL AND tunnel_provision_id IS NOT NULL AND tunnel_revision > 0))");
        DB::statement("ALTER TABLE router_read_jobs ADD CHECK ((transport='local_connector' AND connector_id IS NOT NULL AND connector_revision IS NOT NULL AND tunnel_provision_id IS NULL AND tunnel_revision IS NULL) OR (transport='secure_tunnel' AND connector_id IS NULL AND connector_revision IS NULL AND tunnel_provision_id IS NOT NULL AND tunnel_revision > 0))");
        DB::statement('CREATE UNIQUE INDEX router_one_tunnel_peer ON routers(tunnel_provision_id) WHERE tunnel_provision_id IS NOT NULL');
        DB::unprepared(<<<'SQL'
CREATE FUNCTION router_tunnel_binding_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF (NEW.transport,NEW.tunnel_provision_id,NEW.tunnel_revision) IS DISTINCT FROM (OLD.transport,OLD.tunnel_provision_id,OLD.tunnel_revision) THEN
  RAISE EXCEPTION 'Binding transport tugas/router tetap';
 END IF;
 RETURN NEW;
END; $$;
CREATE TRIGGER router_tunnel_job_guard BEFORE UPDATE ON router_read_jobs FOR EACH ROW EXECUTE FUNCTION router_tunnel_binding_guard();
CREATE TRIGGER router_tunnel_router_guard BEFORE UPDATE ON routers FOR EACH ROW EXECUTE FUNCTION router_tunnel_binding_guard();
SQL);
    }

    public function down(): void
    {
        throw new LogicException('Pemulihan transport berisi riwayat memerlukan cadangan yang disetujui.');
    }
};
