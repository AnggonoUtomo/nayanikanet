<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('network_connections', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('operator_id')->constrained('operators')->restrictOnDelete();
            $t->string('name', 100);
            $t->string('name_key', 64);
            $t->enum('mode', ['local_connector', 'secure_tunnel', 'direct_api_ssl']);
            $t->enum('status', ['DRAFT', 'PENDING_REVIEW', 'REJECTED', 'PROVISIONING', 'PAIRING', 'VERIFYING', 'ACTIVE', 'DEGRADED', 'OFFLINE', 'DISABLED'])->default('DRAFT');
            $t->jsonb('requirements');
            $t->jsonb('checklist');
            $t->boolean('is_default')->default(false);
            $t->bigInteger('revision')->default(1);
            $t->ulid('attempt_id')->nullable();
            $t->ulid('verification_id')->nullable();
            $t->timestampTz('verified_at')->nullable();
            $t->timestamps();
            $t->unique(['operator_id', 'id']);
            $t->unique(['operator_id', 'name_key']);
            $t->index(['operator_id', 'status']);
        });
        Schema::create('connection_events', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('connection_id');
            $t->foreign(['operator_id', 'connection_id'])->references(['operator_id', 'id'])->on('network_connections')->restrictOnDelete();
            $t->foreignUlid('actor_id')->constrained('users')->restrictOnDelete();
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->string('action', 40);
            $t->string('from_status', 30)->nullable();
            $t->string('to_status', 30);
            $t->bigInteger('revision');
            $t->string('reason', 500)->nullable();
            $t->timestampTz('created_at');
            $t->unique(['operator_id', 'request_key']);
            $t->index(['operator_id', 'connection_id', 'created_at']);
        });
        Schema::create('connection_verifications', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('connection_id');
            $t->foreign(['operator_id', 'connection_id'])->references(['operator_id', 'id'])->on('network_connections')->restrictOnDelete();
            $t->bigInteger('profile_revision');
            $t->string('fingerprint', 64);
            $t->enum('outcome', ['PASSED', 'FAILED', 'UNKNOWN']);
            $t->string('code', 40);
            $t->jsonb('checks');
            $t->timestampTz('observed_at');
            $t->timestampTz('expires_at')->nullable();
            $t->timestampTz('created_at');
            $t->unique(['operator_id', 'connection_id', 'id']);
        });
        Schema::table('network_connections', function (Blueprint $t) {
            $t->foreign(['operator_id', 'id', 'verification_id'], 'connections_verification_fk')->references(['operator_id', 'connection_id', 'id'])->on('connection_verifications')->restrictOnDelete();
        });
        DB::statement('ALTER TABLE network_connections ADD CONSTRAINT connection_revision_check CHECK (revision>0)');
        DB::unprepared(<<<'SQL'
CREATE FUNCTION nusanet_connection_history_guard() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN RAISE EXCEPTION 'Riwayat koneksi tidak boleh diubah atau dihapus'; END; $$;
CREATE TRIGGER connection_events_guard BEFORE UPDATE OR DELETE ON connection_events FOR EACH ROW EXECUTE FUNCTION nusanet_connection_history_guard();
CREATE TRIGGER connection_verifications_guard BEFORE UPDATE OR DELETE ON connection_verifications FOR EACH ROW EXECUTE FUNCTION nusanet_connection_history_guard();
CREATE FUNCTION nusanet_connection_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Profil koneksi tidak boleh dihapus'; END IF;
 IF NEW.operator_id IS DISTINCT FROM OLD.operator_id OR NEW.mode IS DISTINCT FROM OLD.mode THEN RAISE EXCEPTION 'Operator dan mode profil tetap'; END IF;
 IF NEW.status='ACTIVE' AND (NEW.verification_id IS NULL OR NEW.verified_at IS NULL) THEN RAISE EXCEPTION 'Aktivasi memerlukan verifikasi'; END IF;
 RETURN NEW;
END; $$;
CREATE TRIGGER network_connections_guard BEFORE UPDATE OR DELETE ON network_connections FOR EACH ROW EXECUTE FUNCTION nusanet_connection_guard();
SQL);
    }

    public function down(): void
    {
        Schema::table('network_connections', fn (Blueprint $t) => $t->dropForeign('connections_verification_fk'));
        Schema::dropIfExists('connection_verifications');
        Schema::dropIfExists('connection_events');
        Schema::dropIfExists('network_connections');
        DB::statement('DROP FUNCTION IF EXISTS nusanet_connection_history_guard()');
        DB::statement('DROP FUNCTION IF EXISTS nusanet_connection_guard()');
    }
};
