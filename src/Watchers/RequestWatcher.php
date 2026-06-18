<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Http\Middleware\WatchRequests;
use Arkhe\Watcher\Support\EntryType;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel;

/**
 * Records HTTP requests by pushing a terminable middleware onto the global
 * stack. The actual recording lives in {@see WatchRequests}; this watcher just
 * wires it up so request monitoring follows the same opt-in toggle as the rest.
 */
class RequestWatcher extends Watcher
{
    public function type(): EntryType
    {
        return EntryType::Request;
    }

    public function register(Application $app): void
    {
        // Only meaningful for HTTP; skip in the console to avoid touching the
        // HTTP kernel during artisan runs.
        if ($app->runningInConsole()) {
            return;
        }

        $app->make(Kernel::class)->pushMiddleware(WatchRequests::class);
    }
}
