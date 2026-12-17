<?php

namespace App\Modules\System\Impersonation\Application\Actions;

use App\Modules\System\AuditLog\Application\Actions\RecordAudit;
use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\Impersonation\Domain\ImpersonationScope;
use App\Modules\System\Impersonation\Infrastructure\ImpersonationSession;
use App\Modules\System\Impersonation\Policies\ImpersonationPolicy;
use App\Modules\System\UserManagement\Infrastructure\Persistence\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class StartImpersonation
{
    public const MARKER = 'nusacore.impersonation';

    public static function binding(string $sessionId): string
    {
        return hash_hmac('sha256', 'NC:impersonation:'.$sessionId, config('app.key'));
    }

    public function execute(Request $request, array $input): void
    {
        abort_if($request->session()->has(self::MARKER), 403);
        $actor = $request->user();
        Gate::forUser($actor)->authorize('viewAny', ImpersonationSession::class);
        if (array_diff(array_keys($input), ['operator_id', 'target_user_id', 'mode', 'duration', 'reason'])) {
            throw ValidationException::withMessages(['reason' => 'Atribut sesi tidak dikenal.']);
        }
        if (is_string($input['reason'] ?? null)) {
            $input['reason'] = trim($input['reason']);
        }
        $limit = max(1, min(15, (int) app(SettingsValues::class)->get('security.impersonation.max_minutes')));
        $data = validator($input, ['operator_id' => 'required|ulid', 'target_user_id' => 'required|ulid', 'mode' => 'required|in:read_only,controlled_write', 'duration' => 'required|integer|min:1|max:'.$limit, 'reason' => ['required', 'string', 'min:10', 'max:500', 'regex:/[\pL]{3,}/u']], ['required' => 'Isian :attribute wajib diisi.', 'ulid' => 'Pilih :attribute yang sah.', 'in' => 'Pilihan tidak tersedia.', 'min' => ':attribute minimal :min.', 'max' => ':attribute maksimal :max.', 'regex' => 'Isi alasan yang bermakna.', 'integer' => 'Durasi harus berupa menit bulat.'], ['operator_id' => 'operator', 'target_user_id' => 'pengguna', 'duration' => 'durasi', 'reason' => 'alasan'])->validate();
        try {
            $session = DB::transaction(function () use ($actor, $data, $request) {
                $original = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
                $target = User::withTrashed()->whereKey($data['target_user_id'])->lockForUpdate()->firstOrFail();
                abort_unless(app(ImpersonationPolicy::class)->eligible($original, $target), 403);
                $scope = app(ImpersonationScope::class)->prepare($original, $target, $data);
                $request->session()->regenerate(true);
                $request->session()->regenerateToken();
                $session = ImpersonationSession::create(['original_actor_id' => $original->id, 'target_user_id' => $target->id, 'reason' => $data['reason'], 'started_at' => now()->utc()->toIso8601String(), 'expires_at' => now()->addMinutes((int) $data['duration'])->utc()->toIso8601String(), 'client_context' => [...$scope, 'binding' => self::binding($request->session()->getId()), 'mode' => $data['mode']]]);
                app(RecordImpersonationAudit::class)->execute($session, 'impersonation.started');

                return $session;
            });
        } catch (AuthorizationException|HttpExceptionInterface $e) {
            if ($e instanceof AuthorizationException || $e->getStatusCode() === 403) {
                app(RecordAudit::class)->execute(['id' => (string) Str::ulid(), 'actor_id' => $actor->id, 'effective_actor_id' => $actor->id, 'impersonation_session_id' => null, 'source' => 'web', 'module' => 'Impersonation', 'event' => 'impersonation.denied', 'subject_type' => 'impersonation_session', 'subject_id' => 'denied', 'old_values' => null, 'new_values' => '{}', 'context' => '{"critical":true}', 'created_at' => now()]);
            }
            throw $e;
        }
        $request->session()->put(self::MARKER, $session->id);
        $request->session()->put('current_operator_id', $session->client_context['operator_id']);
        Inertia::clearHistory();
    }
}
