<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connector_pairing_tokens', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('network_connection_id');
            $t->foreign(['operator_id', 'network_connection_id'])->references(['operator_id', 'id'])->on('network_connections')->restrictOnDelete();
            $t->string('name', 100);
            $t->string('token_hash', 64)->unique();
            $t->foreignUlid('issued_by')->constrained('users')->restrictOnDelete();
            $t->timestampTz('expires_at');
            $t->timestampTz('used_at')->nullable();
            $t->timestampTz('revoked_at')->nullable();
            $t->bigInteger('revision')->default(1);
            $t->timestampTz('created_at');
            $t->index(['operator_id', 'network_connection_id']);
        });
        Schema::create('connectors', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('network_connection_id');
            $t->foreign(['operator_id', 'network_connection_id'])->references(['operator_id', 'id'])->on('network_connections')->restrictOnDelete();
            $t->string('name', 100);
            $t->uuid('installation_id')->unique();
            $t->string('public_key', 44);
            $t->string('public_key_fingerprint', 64)->unique();
            $t->string('credential_hash', 64)->unique();
            $t->string('platform', 30);
            $t->string('version', 30);
            $t->unsignedSmallInteger('protocol_version');
            $t->enum('status', ['UNPAIRED', 'ONLINE', 'STALE', 'OFFLINE', 'REVOKED', 'INCOMPATIBLE_VERSION']);
            $t->timestampTz('paired_at');
            $t->timestampTz('last_seen_at')->nullable();
            $t->timestampTz('revoked_at')->nullable();
            $t->bigInteger('revision')->default(1);
            $t->unique(['operator_id', 'id']);
            $t->unique(['operator_id', 'network_connection_id', 'id']);
        });
        DB::statement('CREATE UNIQUE INDEX connector_current_profile ON connectors(network_connection_id) WHERE revoked_at IS NULL');
        Schema::create('connector_events', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('network_connection_id');
            $t->ulid('connector_id')->nullable();
            $t->foreign(['operator_id', 'network_connection_id'])->references(['operator_id', 'id'])->on('network_connections')->restrictOnDelete();
            $t->foreign(['operator_id', 'network_connection_id', 'connector_id'])->references(['operator_id', 'network_connection_id', 'id'])->on('connectors')->restrictOnDelete();
            $t->foreignUlid('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->string('action', 30);
            $t->ulid('subject_id');
            $t->string('reason', 500)->nullable();
            $t->timestampTz('created_at');
            $t->unique(['operator_id', 'request_key']);
            $t->index(['operator_id', 'subject_id', 'created_at']);
        });
        Schema::create('connector_requests', function (Blueprint $t) {
            $t->ulid('operator_id');
            $t->ulid('connector_id');
            $t->uuid('request_id');
            $t->timestampTz('created_at');
            $t->foreign(['operator_id', 'connector_id'])->references(['operator_id', 'id'])->on('connectors')->restrictOnDelete();
            $t->primary(['connector_id', 'request_id']);
        });
        DB::unprepared(<<<'SQL'
CREATE FUNCTION nusanet_connector_event_guard() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN RAISE EXCEPTION 'Riwayat connector tetap'; END; $$;
CREATE TRIGGER connector_events_guard BEFORE UPDATE OR DELETE ON connector_events FOR EACH ROW EXECUTE FUNCTION nusanet_connector_event_guard();
CREATE FUNCTION nusanet_connector_guard() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN
IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Instalasi tidak boleh dihapus'; END IF;
IF NEW.operator_id IS DISTINCT FROM OLD.operator_id OR NEW.network_connection_id IS DISTINCT FROM OLD.network_connection_id OR NEW.installation_id IS DISTINCT FROM OLD.installation_id OR NEW.public_key IS DISTINCT FROM OLD.public_key OR NEW.public_key_fingerprint IS DISTINCT FROM OLD.public_key_fingerprint THEN RAISE EXCEPTION 'Identitas instalasi tetap'; END IF;
IF OLD.revoked_at IS NOT NULL AND (NEW.revoked_at IS DISTINCT FROM OLD.revoked_at OR NEW.status <> 'REVOKED') THEN RAISE EXCEPTION 'Pencabutan instalasi tetap'; END IF;
RETURN NEW; END; $$;
CREATE TRIGGER connectors_guard BEFORE UPDATE OR DELETE ON connectors FOR EACH ROW EXECUTE FUNCTION nusanet_connector_guard();
SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('connector_requests');
        Schema::dropIfExists('connector_events');
        Schema::dropIfExists('connectors');
        Schema::dropIfExists('connector_pairing_tokens');
        DB::statement('DROP FUNCTION IF EXISTS nusanet_connector_event_guard()');
        DB::statement('DROP FUNCTION IF EXISTS nusanet_connector_guard()');
    }
};
