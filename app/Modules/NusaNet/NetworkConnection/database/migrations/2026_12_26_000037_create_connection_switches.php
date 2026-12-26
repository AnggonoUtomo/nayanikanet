<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connection_switches', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('router_id');
            $t->jsonb('from_binding');
            $t->jsonb('to_binding');
            $t->unsignedInteger('router_revision');
            $t->ulid('source_observation_id');
            $t->ulid('candidate_job_id')->nullable();
            $t->ulid('candidate_observation_id')->nullable();
            $t->string('status', 20)->default('PENDING_READ');
            $t->ulid('requested_by');
            $t->ulid('reviewed_by')->nullable();
            $t->text('reason');
            $t->text('review_reason')->nullable();
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->timestampTz('expires_at');
            $t->timestampTz('applied_at')->nullable();
            $t->timestampsTz();
            $t->unique(['operator_id', 'id']);
            $t->unique(['operator_id', 'request_key']);
            $t->foreign(['operator_id', 'router_id'])->references(['operator_id', 'id'])->on('routers');
            $t->foreign(['operator_id', 'source_observation_id'])->references(['operator_id', 'id'])->on('router_observations');
            $t->foreign(['operator_id', 'candidate_observation_id'])->references(['operator_id', 'id'])->on('router_observations');
            $t->foreign(['operator_id', 'candidate_job_id'])->references(['operator_id', 'id'])->on('router_read_jobs');
            $t->foreign('requested_by')->references('id')->on('users');
            $t->foreign('reviewed_by')->references('id')->on('users');
        });
        Schema::table('router_read_jobs', function (Blueprint $t) {
            $t->ulid('connection_switch_id')->nullable();
            $t->foreign(['operator_id', 'connection_switch_id'])->references(['operator_id', 'id'])->on('connection_switches');
        });
        DB::statement("ALTER TABLE connection_switches ADD CHECK (status IN ('PENDING_READ','READY','FAILED','CANCELLED','APPLYING','APPLIED')), ADD CHECK (router_revision > 0)");
        DB::statement("CREATE UNIQUE INDEX connection_switch_one_open ON connection_switches(router_id) WHERE status IN ('PENDING_READ','READY','APPLYING')");
        DB::unprepared(<<<'SQL'
CREATE FUNCTION router_connection_binding(r jsonb) RETURNS jsonb LANGUAGE sql IMMUTABLE AS $$
 SELECT jsonb_build_object('network_connection_id',r->'network_connection_id','connector_id',r->'connector_id','transport',r->'transport','tunnel_provision_id',r->'tunnel_provision_id','tunnel_revision',r->'tunnel_revision','direct_provision_id',r->'direct_provision_id','direct_revision',r->'direct_revision','reference',r->'reference');
$$;
CREATE FUNCTION router_connection_switch_valid(old_row jsonb,new_row jsonb) RETURNS boolean LANGUAGE sql AS $$
 SELECT EXISTS (SELECT 1 FROM connection_switches s JOIN router_read_jobs j ON j.id=s.candidate_job_id AND j.operator_id=s.operator_id AND j.router_id=s.router_id
 JOIN router_observations o ON o.id=s.candidate_observation_id AND o.job_id=j.id AND o.operator_id=s.operator_id AND o.router_id=s.router_id
 JOIN network_connections p ON p.id=j.network_connection_id AND p.operator_id=s.operator_id
 JOIN operators op ON op.id=s.operator_id
 WHERE s.id=current_setting('nusanet.connection_switch_id',true) AND s.status='APPLYING' AND s.router_id=old_row->>'id' AND s.operator_id=old_row->>'operator_id'
 AND new_row->>'operator_id'=old_row->>'operator_id' AND s.router_revision=(old_row->>'revision')::int AND (new_row->>'revision')::int=s.router_revision+1
 AND s.from_binding=router_connection_binding(old_row) AND s.to_binding=router_connection_binding(new_row)
 AND new_row->>'fingerprint'=old_row->>'fingerprint' AND new_row->>'observation_id'=o.id AND new_row->>'latest_job_id'=j.id
 AND j.connection_switch_id=s.id AND j.router_revision=(new_row->>'revision')::int AND j.status='SUCCEEDED' AND j.type='PPP_DISCOVER' AND j.code='COMPLETED'
 AND j.profile_revision=p.revision AND p.status='ACTIVE' AND op.status='ACTIVE' AND o.code='COMPLETED' AND o.data->>'fingerprint'=old_row->>'fingerprint'
 AND o.observed_at>=CURRENT_TIMESTAMP-interval '5 minutes' AND s.expires_at>CURRENT_TIMESTAMP);
$$;
CREATE FUNCTION router_connection_binding_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF router_connection_binding(to_jsonb(NEW)) IS DISTINCT FROM router_connection_binding(to_jsonb(OLD)) AND NOT router_connection_switch_valid(to_jsonb(OLD),to_jsonb(NEW)) THEN
  RAISE EXCEPTION 'Perpindahan koneksi memerlukan bukti dan persetujuan yang sah';
 END IF;
 RETURN NEW;
END; $$;
CREATE TRIGGER router_connection_guard BEFORE UPDATE ON routers FOR EACH ROW EXECUTE FUNCTION router_connection_binding_guard();
CREATE OR REPLACE FUNCTION router_tunnel_binding_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF (NEW.transport,NEW.tunnel_provision_id,NEW.tunnel_revision) IS DISTINCT FROM (OLD.transport,OLD.tunnel_provision_id,OLD.tunnel_revision) THEN
  IF TG_TABLE_NAME <> 'routers' THEN RAISE EXCEPTION 'Binding transport tugas tetap'; END IF;
  IF NOT router_connection_switch_valid(to_jsonb(OLD),to_jsonb(NEW)) THEN RAISE EXCEPTION 'Binding transport router memerlukan perpindahan sah'; END IF;
 END IF;
 RETURN NEW;
END; $$;
CREATE OR REPLACE FUNCTION router_direct_binding_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF (NEW.direct_provision_id,NEW.direct_revision) IS DISTINCT FROM (OLD.direct_provision_id,OLD.direct_revision) THEN
  IF TG_TABLE_NAME <> 'routers' THEN RAISE EXCEPTION 'Binding langsung tugas tetap'; END IF;
  IF NOT router_connection_switch_valid(to_jsonb(OLD),to_jsonb(NEW)) THEN RAISE EXCEPTION 'Binding langsung router memerlukan perpindahan sah'; END IF;
 END IF;
 RETURN NEW;
END; $$;
CREATE FUNCTION connection_switch_history_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
 IF TG_TABLE_NAME='router_read_jobs' THEN
  IF NEW.connection_switch_id IS DISTINCT FROM OLD.connection_switch_id THEN RAISE EXCEPTION 'Identitas perpindahan tugas tetap'; END IF;
  RETURN NEW;
 END IF;
 IF TG_OP='DELETE' THEN RAISE EXCEPTION 'Riwayat perpindahan tidak boleh dihapus'; END IF;
 IF OLD.status IN ('APPLIED','FAILED','CANCELLED') OR (NEW.operator_id,NEW.router_id,NEW.from_binding,NEW.to_binding,NEW.router_revision,NEW.source_observation_id,NEW.requested_by,NEW.reason,NEW.request_key,NEW.request_hash,NEW.expires_at) IS DISTINCT FROM (OLD.operator_id,OLD.router_id,OLD.from_binding,OLD.to_binding,OLD.router_revision,OLD.source_observation_id,OLD.requested_by,OLD.reason,OLD.request_key,OLD.request_hash,OLD.expires_at)
 OR (OLD.candidate_job_id IS NOT NULL AND NEW.candidate_job_id IS DISTINCT FROM OLD.candidate_job_id)
 OR (OLD.candidate_observation_id IS NOT NULL AND NEW.candidate_observation_id IS DISTINCT FROM OLD.candidate_observation_id) THEN
  RAISE EXCEPTION 'Identitas dan hasil perpindahan tetap';
 END IF;
 RETURN NEW;
END; $$;
CREATE TRIGGER connection_switch_history BEFORE UPDATE OR DELETE ON connection_switches FOR EACH ROW EXECUTE FUNCTION connection_switch_history_guard();
CREATE TRIGGER router_switch_job_history BEFORE UPDATE ON router_read_jobs FOR EACH ROW EXECUTE FUNCTION connection_switch_history_guard();
SQL);
    }

    public function down(): void
    {
        throw new LogicException('Riwayat perpindahan tidak boleh dihapus melalui migrasi balik.');
    }
};
