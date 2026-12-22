<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('network_accounts', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('router_id');
            $t->ulid('subscription_id');
            $t->string('ppp_username', 160)->collation('C');
            $t->string('status', 20)->default('MATCHED');
            $t->unsignedInteger('revision')->default(1);
            $t->unsignedBigInteger('subscription_revision');
            $t->ulid('observation_id')->nullable();
            $t->string('evidence_hash', 64);
            $t->jsonb('managed_fields');
            $t->ulid('approved_by')->nullable();
            $t->timestampTz('approved_at')->nullable();
            $t->string('reason', 500);
            $t->boolean('is_example')->default(false);
            $t->timestampsTz();
            $t->unique(['operator_id', 'id']);
            $t->foreign(['operator_id', 'router_id'])->references(['operator_id', 'id'])->on('routers');
            $t->foreign(['operator_id', 'subscription_id'])->references(['operator_id', 'id'])->on('subscriptions');
            $t->foreign(['operator_id', 'observation_id'])->references(['operator_id', 'id'])->on('router_observations');
            $t->foreign('approved_by')->references('id')->on('users');
        });
        DB::statement("CREATE UNIQUE INDEX network_accounts_active_target ON network_accounts(router_id,ppp_username) WHERE status <> 'RELEASED'");
        DB::statement("CREATE UNIQUE INDEX network_accounts_active_subscription ON network_accounts(subscription_id) WHERE status <> 'RELEASED'");
        DB::statement("ALTER TABLE network_accounts ADD CHECK (status IN ('MATCHED','APPROVED','MANAGED','RELEASED')), ADD CHECK (managed_fields = '[\"disabled\"]'::jsonb), ADD CHECK (revision > 0), ADD CHECK (status NOT IN ('APPROVED','MANAGED') OR (approved_by IS NOT NULL AND approved_at IS NOT NULL)), ADD CHECK (NOT is_example OR status = 'RELEASED')");
        Schema::create('network_account_events', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('network_account_id');
            $t->ulid('actor_id')->nullable();
            $t->uuid('request_key');
            $t->string('request_hash', 64);
            $t->string('action', 20);
            $t->unsignedInteger('revision');
            $t->string('status', 20);
            $t->string('reason', 500);
            $t->timestampTz('created_at');
            $t->unique(['operator_id', 'request_key']);
            $t->unique(['network_account_id', 'revision']);
            $t->foreign(['operator_id', 'network_account_id'])->references(['operator_id', 'id'])->on('network_accounts');
            $t->foreign('actor_id')->references('id')->on('users');
        });
        DB::unprepared("CREATE FUNCTION network_account_history_guard() RETURNS trigger LANGUAGE plpgsql AS \$\$ BEGIN RAISE EXCEPTION 'Riwayat pemetaan tidak boleh diubah atau dihapus'; END \$\$; CREATE TRIGGER network_account_events_history BEFORE UPDATE OR DELETE ON network_account_events FOR EACH ROW EXECUTE FUNCTION network_account_history_guard();");
        DB::unprepared("CREATE FUNCTION network_account_guard() RETURNS trigger LANGUAGE plpgsql AS \$\$ BEGIN IF TG_OP = 'DELETE' THEN RAISE EXCEPTION 'Pemetaan harus dilepas, bukan dihapus'; END IF; IF OLD.status = 'RELEASED' OR NEW.revision <> OLD.revision + 1 OR (NEW.operator_id,NEW.router_id,NEW.subscription_id,NEW.ppp_username,NEW.subscription_revision,NEW.evidence_hash,NEW.managed_fields,NEW.is_example) IS DISTINCT FROM (OLD.operator_id,OLD.router_id,OLD.subscription_id,OLD.ppp_username,OLD.subscription_revision,OLD.evidence_hash,OLD.managed_fields,OLD.is_example) OR NOT ((OLD.status = 'MATCHED' AND NEW.status IN ('APPROVED','RELEASED')) OR (OLD.status = 'APPROVED' AND NEW.status IN ('MANAGED','RELEASED')) OR (OLD.status = 'MANAGED' AND NEW.status = 'RELEASED')) THEN RAISE EXCEPTION 'Transisi atau identitas pemetaan tidak sah'; END IF; RETURN NEW; END \$\$; CREATE TRIGGER network_accounts_guard BEFORE UPDATE OR DELETE ON network_accounts FOR EACH ROW EXECUTE FUNCTION network_account_guard();");
    }

    public function down(): void
    {
        throw new LogicException('Riwayat pemetaan dipertahankan. Pemulihan memerlukan cadangan dan persetujuan.');
    }
};
