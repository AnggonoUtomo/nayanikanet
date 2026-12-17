<?php

namespace App\Modules\NusaNet\Billing\Http\Web;

use App\Modules\NusaNet\Billing\Application\Actions\ExportBillingReport;
use App\Modules\NusaNet\Billing\Application\Queries\BillingReportsTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BillingReportController
{
    private function snapshot(\Closure $read)
    {
        $outer = DB::transactionLevel();

        return DB::transaction(function () use ($outer, $read) {
            if ($outer === 0) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }

            return $read();
        });
    }

    public function index(Request $request, BillingReportsTable $query, ExportBillingReport $export)
    {
        return $this->snapshot(function () use ($request, $query, $export) {
            $table = $query->for($request);

            return Inertia::render('NusaNet/Reports/Index', ['table' => $table, 'exportToken' => $export->token($request, $table)]);
        });
    }

    public function export(Request $request, ExportBillingReport $export)
    {
        $csv = $this->snapshot(fn () => $export->create($request));

        return response($csv)->header('Content-Type', 'text/csv; charset=UTF-8')->header('Content-Disposition', 'attachment; filename="laporan-penagihan.csv"')->header('Cache-Control', 'private, no-store')->header('X-Content-Type-Options', 'nosniff');
    }
}
