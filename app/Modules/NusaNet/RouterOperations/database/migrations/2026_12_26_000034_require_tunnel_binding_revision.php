<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // PostgreSQL menerima CHECK bernilai NULL; revisi tunnel wajib eksplisit.
        foreach (['routers', 'router_read_jobs'] as $table) {
            DB::statement('ALTER TABLE '.$table.' ADD CONSTRAINT '.$table."_tunnel_revision_required CHECK (transport <> 'secure_tunnel' OR (tunnel_revision IS NOT NULL AND tunnel_revision > 0))");
        }
    }

    public function down(): void
    {
        throw new LogicException('Pemulihan kendala transport memerlukan prosedur yang disetujui.');
    }
};
