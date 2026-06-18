<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Http\Middleware;

use Arkhe\Watcher\Watch;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for the Watcher dashboard. An Arkhè root always passes; otherwise the
 * user must hold the configured `watcher.permission`. Also pauses recording
 * for the duration of the request so the monitoring tool never monitors its
 * own dashboard page loads (resumed on terminate — Octane-safe).
 */
class EnsureUserCanWatch
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $permission = (string) config('watcher.permission', 'view-watcher');

        $allowed = $user !== null
            && (
                (method_exists($user, 'isArkheRoot') && $user->isArkheRoot())
                || (method_exists($user, 'can') && $user->can($permission))
            );

        abort_if(! $allowed, 403);

        Watch::pause();

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        Watch::resume();
    }
}
