<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Http\Middleware\WatchRequests;
use Arkhe\Watcher\Support\EntryType;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Routing\Events\RouteMatched;

/**
 * Records HTTP requests by pushing a terminable middleware onto the global
 * stack. The actual recording lives in {@see WatchRequests}; this watcher just
 * wires it up so request monitoring follows the same opt-in toggle as the rest.
 *
 * In addition, three lifecycle markers are captured on the Request via
 * `attributes` (the only safe place — a fresh middleware instance is built
 * for `terminate()`, so an instance property would be lost) :
 *
 *   - `watcher_start`         middleware handle() entry — set by WatchRequests
 *   - `watcher_route_matched` RouteMatched event — controller about to dispatch
 *   - `watcher_handled`       RequestHandled event — response prepared
 *
 * The deltas across those markers expose three meaningful segments in the
 * detail flyout:
 *   bootstrap   (start → route_matched)      framework + global middlewares
 *   handling    (route_matched → handled)    controller + view + business
 *   post_resp   (handled → terminate)        terminate middlewares, logs
 *
 * A request flagged "slow" with most of the time in `bootstrap` means cold
 * start; in `handling` it's the controller / view; in `post_resp` it's a
 * write-heavy terminate (logs, mail dispatch, cache flush…).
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

        $app['events']->listen(RouteMatched::class, static function (RouteMatched $event): void {
            $event->request->attributes->set('watcher_route_matched', microtime(true));
        });

        $app['events']->listen(RequestHandled::class, static function (RequestHandled $event): void {
            $event->request->attributes->set('watcher_handled', microtime(true));
        });
    }
}
