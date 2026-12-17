<?php

namespace App\Modules\System\Impersonation\Http\Web;

use App\Modules\System\GlobalSettings\Application\Queries\SettingsValues;
use App\Modules\System\Impersonation\Application\Actions\ForceEndImpersonation;
use App\Modules\System\Impersonation\Application\Actions\StartImpersonation;
use App\Modules\System\Impersonation\Application\Queries\ImpersonationTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ImpersonationController
{
    public function index(Request $request, ImpersonationTable $sessions): Response
    {
        return Inertia::render('System/Impersonation/Index', ['table' => fn () => $sessions->for($request), 'targets' => fn () => $sessions->targets($request->user()), 'summary' => fn () => $sessions->summary($request->user()), 'maxMinutes' => max(1, min(15, (int) app(SettingsValues::class)->get('security.impersonation.max_minutes')))]);
    }

    public function store(Request $request, StartImpersonation $start): RedirectResponse
    {
        try {
            $start->execute($request, $request->except('_token'));
        } catch (ValidationException $e) {
            $request->replace([]);
            throw $e;
        }

        return to_route('dashboard', [], 303);
    }

    public function stop(): RedirectResponse
    {
        // Middleware menutup marker server sebelum handler; pengulangan tetap aman.
        return to_route('dashboard', [], 303);
    }

    public function forceEnd(Request $request, string $session): RedirectResponse
    {
        app(ForceEndImpersonation::class)->execute($request->user(), $session);

        return to_route('impersonation.index', [], 303);
    }
}
