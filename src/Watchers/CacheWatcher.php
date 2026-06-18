<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Cache\Events\KeyForgotten;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Contracts\Foundation\Application;

/**
 * Cache hit/miss/write/forget tracking. Off by default — it is the noisiest
 * watcher and only pays off when you are actively tuning cache behaviour.
 */
class CacheWatcher extends Watcher
{
    public function type(): EntryType
    {
        return EntryType::Cache;
    }

    public function register(Application $app): void
    {
        $events = $app['events'];

        $events->listen(CacheHit::class, fn (CacheHit $e) => $this->record('hit', $e->key));
        $events->listen(CacheMissed::class, fn (CacheMissed $e) => $this->record('miss', $e->key));
        $events->listen(KeyWritten::class, fn (KeyWritten $e) => $this->record('write', $e->key));
        $events->listen(KeyForgotten::class, fn (KeyForgotten $e) => $this->record('forget', $e->key));
    }

    private function record(string $action, string $key): void
    {
        // The recorder writes its own rows through the cache-less DB layer, but
        // guard against monitoring the framework's internal keys regardless.
        if (str_starts_with($key, 'illuminate:') || str_contains($key, 'watcher')) {
            return;
        }

        Watch::record(IncomingEntry::make(EntryType::Cache, [
            'action' => $action,
            'key'    => $this->trim($key, 500),
        ]));
    }
}
