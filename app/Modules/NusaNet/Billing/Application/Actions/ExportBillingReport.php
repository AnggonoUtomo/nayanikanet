<?php

namespace App\Modules\NusaNet\Billing\Application\Actions;

use App\Modules\NusaNet\Billing\Application\Queries\BillingReport;
use App\Modules\NusaNet\Billing\Application\Queries\BillingReportsTable;
use App\Modules\NusaNet\Billing\Policies\BillingReportPolicy;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ExportBillingReport
{
    public function snapshot(Request $request, array $table): ?array
    {
        if ($table['meta']['total'] > 10000) {
            return null;
        }
        $service = app(BillingReportsTable::class);
        $rows = $service->query($request->user(), $table['state'], $table['as_of'])->limit(10001)->get();
        if ($rows->count() > 10000) {
            return null;
        }
        $columns = array_values(array_filter($table['columns'], fn ($c) => in_array($c['key'], $table['state']['columns'], true)));
        $content = [array_column($columns, 'label')];
        foreach ($rows as $row) {
            $data = app(BillingReport::class)->row($row);
            $content[] = array_map(fn ($c) => $data[$c['key']], $columns);
        }

        return ['content' => $content, 'hash' => hash('sha256', json_encode([$content, $rows], JSON_THROW_ON_ERROR)), 'count' => $rows->count()];
    }

    public function token(Request $request, array $table): ?string
    {
        $ctx = app(BillingReportsTable::class)->context($request->user());
        if (! Gate::forUser($request->user())->allows('download', [BillingReportPolicy::class, $ctx])) {
            return null;
        }
        $snapshot = $this->snapshot($request, $table);
        if (! $snapshot) {
            return null;
        }

        return Crypt::encryptString(json_encode(['actor' => $request->user()->id, 'operator' => $ctx->operatorId, 'until' => now()->addMinutes(10)->timestamp, 'state' => [...$table['state'], 'as_of' => $table['as_of']], 'hash' => $snapshot['hash']], JSON_THROW_ON_ERROR));
    }

    public function create(Request $request): string
    {
        $actor = $request->user();
        $service = app(BillingReportsTable::class);
        $ctx = $service->context($actor);
        Gate::forUser($actor)->authorize('download', [BillingReportPolicy::class, $ctx]);
        abort_unless(array_diff(array_keys($request->except('_token')), ['token']) === [], 422, 'Kolom ekspor tidak dikenal. Muat ulang laporan.');
        $input = $request->validate(['token' => 'required|string|max:20000']);
        try {
            $payload = json_decode(Crypt::decryptString($input['token']), true, 32, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            abort(409, 'Permintaan ekspor tidak berlaku. Muat ulang laporan.');
        }
        abort_unless($payload['actor'] === $actor->id && $payload['operator'] === $ctx->operatorId, 403);
        abort_unless($payload['until'] > now()->timestamp, 409, 'Ekspor kedaluwarsa. Muat ulang laporan.');
        $copy = Request::create($request->url(), 'GET', $payload['state']);
        $copy->setUserResolver(fn () => $actor);
        $copy->setLaravelSession($request->session());
        $table = $service->for($copy);
        $snapshot = $this->snapshot($copy, $table);
        abort_unless($snapshot && hash_equals($payload['hash'], $snapshot['hash']), 409, 'Data berubah sejak laporan dimuat. Muat ulang sebelum ekspor.');
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, "\xEF\xBB\xBF");
        foreach ($snapshot['content'] as $row) {
            fputcsv($stream, array_map(function ($value) {
                $text = (string) $value;

                return preg_match('/^[\s\x00-\x1f]*[=+@-]/u', $text) ? "'".$text : $text;
            }, $row), ',', '"', '', "\r\n");
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null, 'source' => 'web', 'module' => 'Billing', 'event' => 'billing.report_exported', 'subject_type' => 'billing_report', 'subject_id' => $ctx->operatorId, 'old_values' => '{}', 'new_values' => json_encode(['rows' => $snapshot['count']], JSON_THROW_ON_ERROR), 'context' => json_encode(['operator_id' => $ctx->operatorId], JSON_THROW_ON_ERROR), 'created_at' => now()]);

        return $csv;
    }
}
