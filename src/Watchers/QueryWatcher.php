<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Events\QueryExecuted;

class QueryWatcher extends Watcher
{
    public function type(): EntryType
    {
        return EntryType::Query;
    }

    public function register(Application $app): void
    {
        $app['events']->listen(QueryExecuted::class, function (QueryExecuted $event): void {
            $this->record($event);
        });
    }

    private function record(QueryExecuted $event): void
    {
        $time = round($event->time, 2);
        $slowThreshold = (int) config('watcher.slow.query', 100);

        Watch::record(IncomingEntry::make(EntryType::Query, [
            'connection' => $event->connectionName,
            'sql'        => $this->trim($event->sql, 3000),
            'normalized' => $this->trim(\Arkhe\Watcher\Support\SqlFingerprint::normalize($event->sql), 3000),
            'fingerprint' => \Arkhe\Watcher\Support\SqlFingerprint::hash($event->sql),
            'bindings'   => $this->scrub($event->bindings),
            'time'       => $time,
            'slow'       => $time >= $slowThreshold,
        ]));
    }

    /**
     * Avoid persisting binary blobs / oversized binding values verbatim.
     *
     * @param  array<int|string, mixed>  $bindings
     * @return array<int|string, mixed>
     */
    private function scrub(array $bindings): array
    {
        return array_map(function (mixed $binding): mixed {
            if (is_string($binding) && mb_strlen($binding) > 500) {
                return mb_substr($binding, 0, 500).'…';
            }

            if ($binding instanceof \DateTimeInterface) {
                return $binding->format('Y-m-d H:i:s');
            }

            return $binding;
        }, $bindings);
    }
}
