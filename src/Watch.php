<?php

declare(strict_types=1);

namespace Arkhe\Watcher;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Support\Recorder;
use Illuminate\Container\Container;

/**
 * The package's small public surface. Watchers push entries through `record()`;
 * the service provider drives `store()` at flush points. Recording can be
 * paused programmatically (e.g. around a noisy bulk operation) and is governed
 * by the master switch plus per-lifecycle sampling.
 *
 * Static facade-style for ergonomics, but state lives on the singleton
 * {@see Recorder} resolved from the container.
 */
final class Watch
{
    private static bool $paused = false;

    /**
     * Result of the per-lifecycle sampling roll. Null until decided once per
     * lifecycle, then reused so every entry in a batch shares the verdict.
     */
    private static ?bool $sampled = null;

    public static function isEnabled(): bool
    {
        return (bool) config('watcher.enabled', true);
    }

    public static function isRecording(): bool
    {
        return self::isEnabled() && ! self::$paused && self::sampled();
    }

    public static function pause(): void
    {
        self::$paused = true;
    }

    public static function resume(): void
    {
        self::$paused = false;
    }

    /**
     * Run a callback without recording, restoring the previous state after.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function withoutRecording(callable $callback): mixed
    {
        $previous = self::$paused;
        self::$paused = true;

        try {
            return $callback();
        } finally {
            self::$paused = $previous;
        }
    }

    /**
     * Whether a specific watcher is switched on in config.
     */
    public static function watches(EntryType $type): bool
    {
        return (bool) config("watcher.watchers.{$type->value}", true);
    }

    public static function record(IncomingEntry $entry): void
    {
        if (! self::isRecording()) {
            return;
        }

        self::recorder()->record($entry);
    }

    public static function store(): void
    {
        self::recorder()->store();
        // A flush marks the end of a lifecycle: re-roll sampling for the next.
        self::$sampled = null;
    }

    /**
     * Decide once per lifecycle whether this batch is sampled in. Console
     * lifecycles (jobs, commands, schedule) are always kept; only HTTP traffic
     * is sampled, where volume actually warrants it.
     */
    private static function sampled(): bool
    {
        if (self::$sampled !== null) {
            return self::$sampled;
        }

        $rate = (float) config('watcher.sampling', 1.0);

        if ($rate >= 1.0 || app()->runningInConsole()) {
            return self::$sampled = true;
        }

        if ($rate <= 0.0) {
            return self::$sampled = false;
        }

        return self::$sampled = (mt_rand() / mt_getrandmax()) <= $rate;
    }

    private static function recorder(): Recorder
    {
        return Container::getInstance()->make(Recorder::class);
    }
}
