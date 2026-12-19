<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routers', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('network_connection_id');
            $t->ulid('connector_id');
            $t->string('name', 100);
            $t->string('reference', 64);
            $t->string('fingerprint', 64)->nullable()->unique();
            $t->unsignedInteger('revision')->default(1);
            $t->string('status', 30)->default('UNTESTED');
            $t->ulid('latest_job_id')->nullable();
            $t->ulid('observation_id')->nullable();
            $t->timestampTz('observed_at')->nullable();
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->timestampsTz();
            $t->unique(['operator_id', 'id']);
            $t->unique(['connector_id', 'reference']);
            $t->unique(['operator_id', 'request_key']);
            $t->foreign(['operator_id', 'network_connection_id'])->references(['operator_id', 'id'])->on('network_connections');
            $t->foreign(['operator_id', 'network_connection_id', 'connector_id'])->references(['operator_id', 'network_connection_id', 'id'])->on('connectors');
        });
        Schema::create('router_read_jobs', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('router_id');
            $t->ulid('connector_id');
            $t->ulid('network_connection_id');
            $t->string('type', 30);
            $t->string('status', 30)->default('PENDING');
            $t->string('code', 40)->nullable();
            $t->ulid('requested_by');
            $t->text('reason');
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->unsignedInteger('router_revision');
            $t->unsignedInteger('profile_revision');
            $t->unsignedInteger('connector_revision');
            $t->uuid('lease_id')->nullable();
            $t->timestampTz('leased_until')->nullable();
            $t->timestampTz('acknowledged_at')->nullable();
            $t->unsignedInteger('attempts')->default(0);
            $t->string('result_hash', 64)->nullable();
            $t->timestampTz('expires_at');
            $t->timestampTz('finished_at')->nullable();
            $t->timestampsTz();
            $t->unique(['operator_id', 'id']);
            $t->unique(['operator_id', 'request_key']);
            $t->foreign(['operator_id', 'router_id'])->references(['operator_id', 'id'])->on('routers');
            $t->foreign(['operator_id', 'network_connection_id', 'connector_id'])->references(['operator_id', 'network_connection_id', 'id'])->on('connectors');
            $t->foreign('requested_by')->references('id')->on('users');
        });
        Schema::create('router_observations', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('router_id');
            $t->ulid('job_id');
            $t->string('code', 40);
            $t->jsonb('data')->nullable();
            $t->timestampTz('observed_at');
            $t->unique('job_id');
            $t->unique(['operator_id', 'id']);
            $t->foreign(['operator_id', 'router_id'])->references(['operator_id', 'id'])->on('routers');
            $t->foreign(['operator_id', 'job_id'])->references(['operator_id', 'id'])->on('router_read_jobs');
        });
        DB::statement("ALTER TABLE routers ADD CHECK (status IN ('UNTESTED','SUPPORTED','LIMITED','UNREACHABLE','UNSUPPORTED','CONFLICT'))");
        DB::statement("ALTER TABLE router_read_jobs ADD CHECK (type IN ('ROUTER_INSPECT','PPP_DISCOVER')), ADD CHECK (status IN ('PENDING','VALIDATING','RUNNING','SUCCEEDED','FAILED','VERIFYING','SUPERSEDED'))");
        DB::statement("CREATE UNIQUE INDEX router_one_open_job ON router_read_jobs(router_id) WHERE status IN ('PENDING','VALIDATING','RUNNING')");
        DB::statement('ALTER TABLE routers ADD FOREIGN KEY (operator_id,latest_job_id) REFERENCES router_read_jobs(operator_id,id), ADD FOREIGN KEY (operator_id,observation_id) REFERENCES router_observations(operator_id,id)');
        DB::unprepared("CREATE FUNCTION router_observation_guard() RETURNS trigger LANGUAGE plpgsql AS \$\$ BEGIN RAISE EXCEPTION 'Pengamatan router adalah riwayat tetap'; END \$\$; CREATE TRIGGER router_observations_history BEFORE UPDATE OR DELETE ON router_observations FOR EACH ROW EXECUTE FUNCTION router_observation_guard();");
        DB::unprepared("CREATE FUNCTION router_job_guard() RETURNS trigger LANGUAGE plpgsql AS \$\$ BEGIN IF TG_OP = 'DELETE' THEN RAISE EXCEPTION 'Tugas router tidak boleh dihapus'; END IF; IF OLD.status IN ('SUCCEEDED','FAILED','SUPERSEDED') OR (NEW.operator_id,NEW.router_id,NEW.connector_id,NEW.network_connection_id,NEW.type,NEW.request_key,NEW.request_hash,NEW.router_revision,NEW.profile_revision,NEW.connector_revision,NEW.requested_by,NEW.reason,NEW.expires_at) IS DISTINCT FROM (OLD.operator_id,OLD.router_id,OLD.connector_id,OLD.network_connection_id,OLD.type,OLD.request_key,OLD.request_hash,OLD.router_revision,OLD.profile_revision,OLD.connector_revision,OLD.requested_by,OLD.reason,OLD.expires_at) THEN RAISE EXCEPTION 'Identitas/hasil tugas tetap'; END IF; RETURN NEW; END \$\$; CREATE TRIGGER router_jobs_history BEFORE UPDATE OR DELETE ON router_read_jobs FOR EACH ROW EXECUTE FUNCTION router_job_guard();");
    }

    public function down(): void
    {
        throw new LogicException('Pemulihan skema berisi riwayat memerlukan prosedur cadangan yang disetujui.');
    }
};
