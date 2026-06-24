<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Http\Middleware;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Terminable middleware that records one entry per HTTP request. Pushed onto
 * the global stack by {@see \Arkhe\Watcher\Watchers\RequestWatcher}. Duration
 * is carried on the request itself (a fresh middleware instance is built for
 * terminate(), so an instance property would be lost).
 */
class WatchRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('watcher_start', microtime(true));

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! Watch::isRecording() || ! Watch::watches(EntryType::Request) || $this->ignored($request)) {
            return;
        }

        $now = microtime(true);
        $start = (float) $request->attributes->get('watcher_start', $now);
        $routeMatched = (float) $request->attributes->get('watcher_route_matched', $start);
        $handled = (float) $request->attributes->get('watcher_handled', $now);

        $duration = round(($now - $start) * 1000, 2);

        $payload = [
            'method'      => $request->getMethod(),
            'uri'         => '/'.ltrim($request->path(), '/'),
            'route'       => $request->route()?->getName(),
            'action'      => $request->route()?->getActionName(),
            'status'      => $response->getStatusCode(),
            'duration'    => $duration,
            'slow'        => $duration >= (int) config('watcher.slow.request', 1000),
            'ip'          => $request->ip(),
            'user_id'     => $request->user()?->getAuthIdentifier(),
            'memory'      => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
        ];

        // Cycle de vie : segments bootstrap / handling / post_resp en ms.
        // Quand `RouteMatched` / `RequestHandled` n'ont pas fired (ex. 404
        // pré-routing, abort très tôt) on garde le total dans `bootstrap`
        // pour ne pas perdre l'info.
        $payload['timing'] = [
            'bootstrap_ms' => round(($routeMatched - $start) * 1000, 2),
            'handling_ms' => round(($handled - $routeMatched) * 1000, 2),
            'post_resp_ms' => round(($now - $handled) * 1000, 2),
        ];

        Watch::record(IncomingEntry::make(EntryType::Request, $payload));
    }

    private function ignored(Request $request): bool
    {
        $path = $request->path();

        foreach ((array) config('watcher.ignore_paths', []) as $pattern) {
            if (Str::is($pattern, $path)) {
                return true;
            }
        }

        return false;
    }
}
