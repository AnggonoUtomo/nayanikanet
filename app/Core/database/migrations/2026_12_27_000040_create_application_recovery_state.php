<?php

use App\Core\Support\RecoveryState;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_recovery_state', function (Blueprint $t): void {
            $t->unsignedSmallInteger('id')->primary();
            $t->uuid('generation');
        });
        app(RecoveryState::class)->initialize();
    }

    public function down(): void
    {
        throw new LogicException('Pengaman pemulihan dipertahankan; gunakan cadangan dan prosedur pemulihan.');
    }
};
