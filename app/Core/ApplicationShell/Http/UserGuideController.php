<?php

namespace App\Core\ApplicationShell\Http;

use App\Core\ApplicationShell\Application\Queries\UserGuide;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserGuideController
{
    public function index(UserGuide $guide): Response
    {
        Gate::authorize('identity.viewSelf');

        return Inertia::render('System/Guide/Index', ['guide' => $guide->content()]);
    }

    public function download(string $edition, UserGuide $guide): BinaryFileResponse
    {
        Gate::authorize('identity.viewSelf');
        $path = $guide->publication($edition);
        abort_unless(is_file($path), 404);

        return response()->download($path, basename($path), ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
