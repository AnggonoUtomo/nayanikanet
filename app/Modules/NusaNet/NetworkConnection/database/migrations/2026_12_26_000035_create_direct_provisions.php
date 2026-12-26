<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('direct_provisions', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('operator_id');
            $t->ulid('network_connection_id')->unique();
            $t->string('reader_key', 100);
            $t->string('target_key', 100);
            $t->string('target_hash', 64);
            $t->unsignedInteger('binding_revision');
            $t->text('username');
            $t->text('password');
            $t->timestampsTz();
            $t->unique(['reader_key', 'target_key']);
            $t->unique(['operator_id', 'network_connection_id', 'id']);
            $t->foreign(['operator_id', 'network_connection_id'])->references(['operator_id', 'id'])->on('network_connections');
        });
        DB::statement('ALTER TABLE direct_provisions ADD CHECK (binding_revision > 0)');
    }

    public function down(): void
    {
        throw new LogicException('Pemulihan akses berisi riwayat memerlukan cadangan yang disetujui.');
    }
};
