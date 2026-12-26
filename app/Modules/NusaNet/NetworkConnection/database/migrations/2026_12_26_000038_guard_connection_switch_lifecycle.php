<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE connection_switches
            ADD CHECK (from_binding <> to_binding),
            ADD CHECK (status NOT IN ('READY','APPLYING','APPLIED') OR (candidate_job_id IS NOT NULL AND candidate_observation_id IS NOT NULL)),
            ADD CHECK (status NOT IN ('APPLYING','APPLIED') OR (reviewed_by IS NOT NULL AND review_reason IS NOT NULL AND length(trim(review_reason)) >= 5)),
            ADD CHECK (status <> 'APPLIED' OR applied_at IS NOT NULL)");
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION connection_switch_history_guard() RETURNS trigger LANGUAGE plpgsql AS $$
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
 IF NEW.status IS DISTINCT FROM OLD.status AND NOT (
  (OLD.status='PENDING_READ' AND NEW.status IN ('READY','FAILED','CANCELLED')) OR
  (OLD.status='READY' AND NEW.status IN ('APPLYING','CANCELLED')) OR
  (OLD.status='APPLYING' AND NEW.status='APPLIED')) THEN
  RAISE EXCEPTION 'Urutan status perpindahan tidak sah';
 END IF;
 IF NEW.status='READY' AND NOT EXISTS (
  SELECT 1 FROM router_read_jobs j JOIN router_observations o ON o.job_id=j.id AND o.operator_id=j.operator_id AND o.router_id=j.router_id
  WHERE j.id=NEW.candidate_job_id AND j.connection_switch_id=NEW.id AND j.operator_id=NEW.operator_id AND j.router_id=NEW.router_id
  AND j.router_revision=NEW.router_revision+1 AND j.type='PPP_DISCOVER' AND j.status='SUCCEEDED' AND j.code='COMPLETED'
  AND o.id=NEW.candidate_observation_id AND o.code='COMPLETED') THEN
  RAISE EXCEPTION 'Status siap memerlukan hasil baca tujuan yang sah';
 END IF;
 IF NEW.status='APPLIED' AND NOT EXISTS (
  SELECT 1 FROM routers r WHERE r.id=NEW.router_id AND r.operator_id=NEW.operator_id AND r.revision=NEW.router_revision+1
  AND router_connection_binding(to_jsonb(r))=NEW.to_binding AND r.latest_job_id=NEW.candidate_job_id AND r.observation_id=NEW.candidate_observation_id) THEN
  RAISE EXCEPTION 'Status selesai memerlukan binding yang sudah diterapkan';
 END IF;
 RETURN NEW;
END; $$;
SQL);
    }

    public function down(): void
    {
        throw new LogicException('Pelindung riwayat tidak boleh dihapus melalui migrasi balik.');
    }
};
