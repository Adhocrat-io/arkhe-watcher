<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Tests\Stubs;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * No-op middleware standing in for Arkhè Main's `arkhe.backend` alias in tests.
 */
class Passthrough
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }
}
