<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Events\ConnectionFailed;
use Illuminate\Http\Client\Events\ResponseReceived;

/**
 * Outgoing HTTP calls made through Laravel's Http client — useful for spotting
 * slow or failing third-party API dependencies from inside the app.
 */
class HttpClientWatcher extends Watcher
{
    public function type(): EntryType
    {
        return EntryType::Http;
    }

    public function register(Application $app): void
    {
        $events = $app['events'];

        $events->listen(ResponseReceived::class, function (ResponseReceived $event): void {
            $seconds = $event->response->handlerStats()['total_time'] ?? null;

            Watch::record(IncomingEntry::make(EntryType::Http, [
                'method'   => $event->request->method(),
                'url'      => $this->trim($event->request->url(), 1000),
                'status'   => $event->response->status(),
                'success'  => $event->response->successful(),
                'duration' => $seconds !== null ? round((float) $seconds * 1000, 2) : null,
            ]));
        });

        $events->listen(ConnectionFailed::class, function (ConnectionFailed $event): void {
            Watch::record(IncomingEntry::make(EntryType::Http, [
                'method'   => $event->request->method(),
                'url'      => $this->trim($event->request->url(), 1000),
                'status'   => null,
                'success'  => false,
                'duration' => null,
                'error'    => 'Connection failed',
            ]));
        });
    }
}
