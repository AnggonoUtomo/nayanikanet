<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pilot_reviews', function (Blueprint $t): void {
            $t->ulid('id')->primary();
            $t->ulid('operator_id')->nullable()->index();
            $t->foreign('operator_id')->references('id')->on('operators');
            $t->foreignUlid('actor_id')->constrained('users');
            $t->string('signer_name', 255);
            $t->string('scope', 12);
            $t->string('decision', 12);
            $t->string('commit', 40);
            $t->jsonb('gates');
            $t->string('evidence_hash', 64);
            $t->string('reason', 1000);
            $t->timestampTz('created_at');
        });
        DB::statement("ALTER TABLE pilot_reviews ADD CHECK (decision IN ('TUNDA','BERSYARAT','LANJUT')), ADD CHECK (scope IN ('platform','operator'))");
        DB::unprepared('CREATE TRIGGER pilot_reviews_history BEFORE UPDATE OR DELETE ON pilot_reviews FOR EACH ROW EXECUTE FUNCTION nusanet_connection_history_guard()');
    }

    public function down(): void
    {
        throw new LogicException('Riwayat penerimaan dipertahankan.');
    }
};
