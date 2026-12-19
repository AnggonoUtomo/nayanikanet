<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connector_jobs', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('operator_id')->constrained('operators')->restrictOnDelete();
            $t->ulid('network_connection_id');
            $t->ulid('connector_id')->nullable();
            $t->enum('type', ['CONNECTOR_DIAGNOSTIC']);
            $t->enum('status', ['PENDING', 'VALIDATING', 'RUNNING', 'VERIFYING', 'SUCCEEDED', 'PENDING_CONNECTION', 'FAILED', 'CANCELLED', 'SUPERSEDED']);
            $t->foreignUlid('requested_by')->constrained('users')->restrictOnDelete();
            $t->enum('requested_scope', ['tenant', 'platform']);
            $t->string('reason', 500);
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->unsignedBigInteger('profile_revision');
            $t->unsignedBigInteger('connector_revision')->nullable();
            $t->unsignedBigInteger('revision')->default(1);
            $t->unsignedInteger('attempts')->default(0);
            $t->uuid('lease_id')->nullable();
            $t->timestampTz('leased_until')->nullable();
            $t->timestampTz('acknowledged_at')->nullable();
            $t->timestampTz('expires_at');
            $t->timestampTz('created_at');
            $t->timestampTz('updated_at');
            $t->timestampTz('finished_at')->nullable();
            $t->string('code', 50)->nullable();
            $t->jsonb('observation')->nullable();
            $t->string('result_hash', 64)->nullable();
            $t->unique(['operator_id', 'request_key']);
            $t->unique(['operator_id', 'network_connection_id', 'id']);
            $t->foreign(['operator_id', 'network_connection_id'])->references(['operator_id', 'id'])->on('network_connections')->restrictOnDelete();
            $t->foreign(['operator_id', 'network_connection_id', 'connector_id'])->references(['operator_id', 'network_connection_id', 'id'])->on('connectors')->restrictOnDelete();
            $t->index(['operator_id', 'created_at']);
        });
        DB::statement("CREATE UNIQUE INDEX connector_job_current ON connector_jobs (connector_id) WHERE status IN ('PENDING','PENDING_CONNECTION','VALIDATING','RUNNING','VERIFYING') AND connector_id IS NOT NULL");
        Schema::create('connector_job_attempts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('network_connection_id');
            $t->ulid('job_id');
            $t->ulid('connector_id');
            $t->unsignedInteger('sequence');
            $t->enum('status', ['LEASED', 'ACKNOWLEDGED', 'FINISHED', 'EXPIRED', 'UNKNOWN']);
            $t->timestampTz('created_at');
            $t->timestampTz('leased_until');
            $t->timestampTz('acknowledged_at')->nullable();
            $t->timestampTz('finished_at')->nullable();
            $t->string('code', 50)->nullable();
            $t->unique(['job_id', 'sequence']);
            $t->foreign(['operator_id', 'network_connection_id', 'job_id'])->references(['operator_id', 'network_connection_id', 'id'])->on('connector_jobs')->restrictOnDelete();
            $t->foreign(['operator_id', 'network_connection_id', 'connector_id'])->references(['operator_id', 'network_connection_id', 'id'])->on('connectors')->restrictOnDelete();
        });
        Schema::table('connector_requests', function (Blueprint $t) {
            $t->string('operation', 40)->nullable();
            $t->string('request_hash', 64)->nullable();
            $t->jsonb('response')->nullable();
        });
        DB::unprepared(<<<'SQL'
CREATE FUNCTION connector_job_guard() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN
IF TG_OP = 'DELETE' THEN RAISE EXCEPTION 'Riwayat tugas tidak dapat dihapus'; END IF;
IF ROW(NEW.id,NEW.operator_id,NEW.network_connection_id,NEW.connector_id,NEW.type,NEW.requested_by,NEW.requested_scope,NEW.request_key,NEW.request_hash,NEW.profile_revision,NEW.connector_revision,NEW.reason,NEW.created_at,NEW.expires_at) IS DISTINCT FROM ROW(OLD.id,OLD.operator_id,OLD.network_connection_id,OLD.connector_id,OLD.type,OLD.requested_by,OLD.requested_scope,OLD.request_key,OLD.request_hash,OLD.profile_revision,OLD.connector_revision,OLD.reason,OLD.created_at,OLD.expires_at) THEN RAISE EXCEPTION 'Identitas tugas tidak dapat diubah'; END IF;
IF OLD.status IN ('SUCCEEDED','FAILED','CANCELLED','SUPERSEDED') AND NEW IS DISTINCT FROM OLD THEN RAISE EXCEPTION 'Hasil akhir tugas tidak dapat diubah'; END IF;
RETURN NEW; END $$;
CREATE TRIGGER connector_job_history BEFORE UPDATE OR DELETE ON connector_jobs FOR EACH ROW EXECUTE FUNCTION connector_job_guard();
CREATE FUNCTION connector_attempt_guard() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN
IF TG_OP = 'DELETE' THEN RAISE EXCEPTION 'Percobaan tidak dapat dihapus'; END IF;
IF ROW(NEW.id,NEW.operator_id,NEW.network_connection_id,NEW.job_id,NEW.connector_id,NEW.sequence,NEW.created_at,NEW.leased_until) IS DISTINCT FROM ROW(OLD.id,OLD.operator_id,OLD.network_connection_id,OLD.job_id,OLD.connector_id,OLD.sequence,OLD.created_at,OLD.leased_until) OR (OLD.finished_at IS NOT NULL AND NEW IS DISTINCT FROM OLD) THEN RAISE EXCEPTION 'Riwayat percobaan tetap'; END IF;
RETURN NEW; END $$;
CREATE TRIGGER connector_attempt_history BEFORE UPDATE OR DELETE ON connector_job_attempts FOR EACH ROW EXECUTE FUNCTION connector_attempt_guard();
SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('connector_job_attempts');
        Schema::dropIfExists('connector_jobs');
        DB::statement('DROP FUNCTION IF EXISTS connector_attempt_guard()');
        DB::statement('DROP FUNCTION IF EXISTS connector_job_guard()');
        Schema::table('connector_requests', fn (Blueprint $t) => $t->dropColumn(['operation', 'request_hash', 'response']));
    }
};
