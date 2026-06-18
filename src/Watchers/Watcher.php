<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\Foundation\Application;

/**
 * Base class for every collector. A watcher subscribes to framework events in
 * {@see register()} and translates them into {@see \Arkhe\Watcher\Support\IncomingEntry}
 * objects handed to {@see Watch::record()}.
 */
abstract class Watcher
{
    /**
     * The entry type this watcher produces — used to honour the per-watcher
     * config toggle.
     */
    abstract public function type(): EntryType;

    /**
     * Wire up event listeners on the application instance.
     */
    abstract public function register(Application $app): void;

    /**
     * Whether this watcher is enabled in config.
     */
    public function enabled(): bool
    {
        return Watch::watches($this->type());
    }

    /**
     * Truncate a string for storage, keeping payloads bounded.
     */
    protected function trim(?string $value, int $limit = 5000): ?string
    {
        if ($value === null) {
            return null;
        }

        return mb_strlen($value) > $limit
            ? mb_substr($value, 0, $limit).'…'
            : $value;
    }
}
