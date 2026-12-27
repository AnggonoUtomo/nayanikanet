<?php

namespace App\Modules\NusaNet\ReportingOperations\Application\Actions;

use App\Core\Support\RecoveryState;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\OperationsSummary;
use App\Modules\NusaNet\OperatorManagement\Application\Queries\ResolveOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Domain\OperatorContext;
use App\Modules\NusaNet\ReportingOperations\Policies\OperationsPolicy;
use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RecordPilotReview
{
    public function execute(User $actor, ?OperatorContext $ctx, array $input): string
    {
        Gate::forUser($actor)->authorize($ctx ? 'review' : 'platformReview', [OperationsPolicy::class, $ctx]);
        abort_unless(array_diff(array_keys($input), ['decision', 'reason', 'commit', 'gates', 'confirmed', 'operator_id']) === [], 422);
        $d = validator($input, ['decision' => 'required|in:TUNDA,BERSYARAT,LANJUT', 'reason' => 'required|string|min:10|max:1000|not_regex:/[\x00-\x1f\x7f]/', 'commit' => 'required|regex:/^[a-f0-9]{40}$/D', 'gates' => 'required|array|size:15', 'gates.*' => 'required|array:status,evidence', 'gates.*.status' => 'required|in:PASS,FAIL,NOT_VERIFIED,CONDITIONAL', 'gates.*.evidence' => 'present|nullable|string|max:500|not_regex:/[\x00-\x1f\x7f]/', 'confirmed' => 'accepted'])->validate();
        $keys = array_map(fn ($n) => sprintf('G%02d', $n), range(1, 15));
        if (array_diff($keys, array_keys($d['gates']))) {
            throw ValidationException::withMessages(['gates' => 'Isi seluruh pemeriksaan G01 sampai G15.']);
        }
        foreach ($d['gates'] as $gate) {
            if ($gate['status'] === 'PASS' && strlen(trim($gate['evidence'] ?? '')) < 5) {
                throw ValidationException::withMessages(['gates' => 'Hasil lulus wajib memiliki rujukan bukti.']);
            }
        }
        $operator = $ctx?->operatorId ?? (validator($input, ['operator_id' => 'nullable|ulid'])->validate()['operator_id'] ?? null);
        abort_if($ctx && isset($input['operator_id']) && $input['operator_id'] !== $operator, 403);
        $id = (string) Str::ulid();
        $d['gates'] = array_map(fn ($gate) => ['status' => $gate['status'], 'evidence' => trim($gate['evidence'] ?? '')], $d['gates']);
        ksort($d['gates']);
        DB::transaction(function () use ($id, $actor, $ctx, $operator, $d): void {
            Gate::forUser($actor)->authorize($ctx ? 'review' : 'platformReview', [OperationsPolicy::class, $ctx]);
            if ($operator) {
                app(OperationsSummary::class)->lockPilot($operator);
            }
            $hash = hash('sha256', json_encode([$d['commit'], $d['gates'], app(RecoveryState::class)->generation()]));
            if ($d['decision'] === 'LANJUT') {
                $partner = DB::table('pilot_reviews')->where('operator_id', $operator)->where('scope', $ctx ? 'platform' : 'operator')->orderByDesc('created_at')->orderByDesc('id')->first();
                $signer = $partner ? User::find($partner->actor_id) : null;
                $partnerAllowed = false;
                if ($signer) {
                    try {
                        $otherContext = $ctx ? null : app(ResolveOperatorContext::class)->resolve($signer, $operator);
                        $partnerAllowed = Gate::forUser($signer)->allows($ctx ? 'platformReview' : 'review', [OperationsPolicy::class, $otherContext]);
                    } catch (\Throwable) {
                        $partnerAllowed = false;
                    }
                }
                if (! $operator || in_array(false, array_map(fn ($g) => $g['status'] === 'PASS', $d['gates']), true) || ! $partner || ! $partnerAllowed || $partner->actor_id === $actor->id || ! in_array($partner->decision, ['BERSYARAT', 'LANJUT'], true) || ! hash_equals($hash, $partner->evidence_hash) || CarbonImmutable::parse($partner->created_at)->lt(now()->subDay())) {
                    throw ValidationException::withMessages(['decision' => 'Lanjut uji coba memerlukan 15 bukti lulus dan catatan pasangan platform/Owner yang masih sah pada operator, commit dan bukti yang sama. Catat Bersyarat dahulu untuk menunggu pasangan.']);
                }
            }
            DB::table('pilot_reviews')->insert(['id' => $id, 'operator_id' => $operator, 'actor_id' => $actor->id, 'signer_name' => $actor->fresh()->name, 'scope' => $ctx ? 'operator' : 'platform', 'decision' => $d['decision'], 'commit' => $d['commit'], 'gates' => json_encode($d['gates']), 'evidence_hash' => $hash, 'reason' => $d['reason'], 'created_at' => now()->toIso8601String()]);
            app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null, 'source' => 'web', 'module' => 'ReportingOperations', 'event' => 'pilot.reviewed', 'subject_type' => 'pilot_review', 'subject_id' => $id, 'old_values' => '{}', 'new_values' => json_encode(['decision' => $d['decision'], 'commit' => $d['commit']]), 'context' => json_encode(['operator_id' => $operator]), 'created_at' => now()->toIso8601String()]);
        });

        return $id;
    }
}
