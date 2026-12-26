<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('network_write_access', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('router_id');
            $t->string('writer_key', 160);
            $t->string('target_hash', 64);
            $t->text('username');
            $t->text('password');
            $t->unsignedInteger('revision')->default(1);
            $t->ulid('prepared_by');
            $t->timestampsTz();
            $t->unique(['operator_id', 'router_id']);
            $t->foreign(['operator_id', 'router_id'])->references(['operator_id', 'id'])->on('routers');
            $t->foreign('prepared_by')->references('id')->on('users');
        });
        Schema::create('network_decisions', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('network_account_id');
            $t->unsignedInteger('revision')->default(1);
            $t->boolean('desired_disabled');
            $t->ulid('last_job_id')->nullable();
            $t->jsonb('observed')->nullable();
            $t->timestampTz('observed_at')->nullable();
            $t->timestampsTz();
            $t->unique(['operator_id', 'network_account_id']);
            $t->unique(['operator_id', 'id']);
            $t->foreign(['operator_id', 'network_account_id'])->references(['operator_id', 'id'])->on('network_accounts');
        });
        Schema::create('network_jobs', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('network_account_id');
            $t->ulid('network_decision_id');
            $t->ulid('router_id');
            $t->ulid('network_connection_id');
            $t->ulid('connector_id')->nullable();
            $t->ulid('requested_by');
            $t->string('transport', 24);
            $t->string('operation', 12);
            $t->string('phase', 12)->default('PREPARE');
            $t->string('status', 24)->default('PENDING');
            $t->unsignedInteger('decision_revision');
            $t->boolean('desired_disabled');
            $t->jsonb('snapshot');
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->string('reason', 500);
            $t->string('code', 40)->nullable();
            $t->jsonb('before')->nullable();
            $t->jsonb('after')->nullable();
            $t->timestampTz('not_before')->nullable();
            $t->timestampTz('expires_at');
            $t->timestampTz('verified_at')->nullable();
            $t->timestampTz('created_at');
            $t->timestampTz('finished_at')->nullable();
            $t->unique(['operator_id', 'id']);
            $t->unique(['operator_id', 'request_key']);
            $t->unique(['network_decision_id', 'decision_revision']);
            $t->index(['status', 'expires_at']);
            foreach (['network_account_id' => 'network_accounts', 'network_decision_id' => 'network_decisions', 'router_id' => 'routers', 'network_connection_id' => 'network_connections'] as $column => $table) {
                $t->foreign(['operator_id', $column])->references(['operator_id', 'id'])->on($table);
            }
            $t->foreign('connector_id')->references('id')->on('connectors');
            $t->foreign('requested_by')->references('id')->on('users');
        });
        DB::statement("CREATE UNIQUE INDEX network_jobs_one_active ON network_jobs(network_account_id) WHERE status IN ('PENDING','VALIDATING','RUNNING','VERIFYING','PENDING_CONNECTION')");
        DB::statement("ALTER TABLE network_jobs ADD CHECK(operation IN ('SUSPEND','RESTORE','VERIFY')), ADD CHECK(phase IN ('PREPARE','DISABLE','DISCONNECT','ENABLE','VERIFY')), ADD CHECK(status IN ('PENDING','VALIDATING','RUNNING','VERIFYING','SUCCEEDED','PENDING_CONNECTION','FAILED','CANCELLED','SUPERSEDED')), ADD CHECK(decision_revision>0), ADD CHECK(transport IN ('local_connector','secure_tunnel','direct_api_ssl')), ADD CHECK((transport='local_connector')=(connector_id IS NOT NULL)), ADD CHECK(status<>'SUCCEEDED' OR (code='COMPLETED' AND \"after\" IS NOT NULL AND verified_at IS NOT NULL))");
        Schema::create('network_job_attempts', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('network_job_id');
            $t->uuid('lease_id')->unique();
            $t->string('phase', 12);
            $t->timestampTz('leased_until');
            $t->timestampTz('permit_until')->nullable();
            $t->timestampTz('acknowledged_at')->nullable();
            $t->string('result_hash', 64)->nullable();
            $t->jsonb('result')->nullable();
            $t->timestampTz('created_at');
            $t->timestampTz('finished_at')->nullable();
            $t->foreign(['operator_id', 'network_job_id'])->references(['operator_id', 'id'])->on('network_jobs');
            $t->index(['network_job_id', 'created_at']);
        });
        Schema::create('network_job_events', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('network_job_id');
            $t->ulid('actor_id')->nullable();
            $t->string('event', 40);
            $t->string('status', 24);
            $t->jsonb('details');
            $t->timestampTz('created_at');
            $t->foreign(['operator_id', 'network_job_id'])->references(['operator_id', 'id'])->on('network_jobs');
        });
        Schema::create('network_emergency_controls', function (Blueprint $t) {
            $t->unsignedSmallInteger('id')->primary();
            $t->boolean('enabled')->default(false);
            $t->unsignedInteger('revision')->default(1);
            $t->ulid('actor_id')->nullable();
            $t->string('reason', 500)->nullable();
            $t->timestampTz('updated_at')->nullable();
        });
        DB::table('network_emergency_controls')->insert(['id' => 1, 'enabled' => false, 'revision' => 1]);
        DB::unprepared('CREATE TRIGGER network_job_events_history BEFORE UPDATE OR DELETE ON network_job_events FOR EACH ROW EXECUTE FUNCTION network_account_history_guard()');
        DB::unprepared(<<<'SQL'
CREATE FUNCTION network_job_guard() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN
 IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Riwayat tugas jaringan tidak boleh dihapus'; END IF;
 IF OLD.status IN ('SUCCEEDED','FAILED','CANCELLED','SUPERSEDED') OR
 (NEW.operator_id,NEW.network_account_id,NEW.network_decision_id,NEW.router_id,NEW.network_connection_id,NEW.connector_id,NEW.requested_by,NEW.transport,NEW.operation,NEW.decision_revision,NEW.desired_disabled,NEW.snapshot,NEW.request_key,NEW.request_hash,NEW.reason,NEW.created_at,NEW.expires_at)
 IS DISTINCT FROM
 (OLD.operator_id,OLD.network_account_id,OLD.network_decision_id,OLD.router_id,OLD.network_connection_id,OLD.connector_id,OLD.requested_by,OLD.transport,OLD.operation,OLD.decision_revision,OLD.desired_disabled,OLD.snapshot,OLD.request_key,OLD.request_hash,OLD.reason,OLD.created_at,OLD.expires_at)
 THEN RAISE EXCEPTION 'Identitas dan hasil akhir tugas jaringan tidak boleh ditimpa'; END IF; RETURN NEW; END $$;
CREATE TRIGGER network_jobs_guard BEFORE UPDATE OR DELETE ON network_jobs FOR EACH ROW EXECUTE FUNCTION network_job_guard();
SQL);
    }

    public function down(): void
    {
        throw new LogicException('Riwayat operasi jaringan dipertahankan; pemulihan memerlukan cadangan dan persetujuan.');
    }
};
