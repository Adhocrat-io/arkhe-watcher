<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Support;

use Arkhe\Watcher\Models\WatcherSetting;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Runtime settings store. The config file provides the defaults; this store
 * layers dashboard-edited overrides on top, persisted in the single-row
 * `watcher_settings` table and merged into `config('watcher.*')` at boot
 * (before the watchers register, so toggles take effect).
 */
final class Settings
{
    /**
     * The config keys editable from the dashboard. Anything outside this list
     * stays config-file only.
     */
    public const KEYS = ['enabled', 'watchers', 'retention_days', 'sampling', 'poll_interval'];

    /** Per-request memoisation of the stored overrides. */
    private static ?array $cache = null;

    /**
     * The stored overrides ([] when none / table missing / unreadable).
     *
     * @return array<string, mixed>
     */
    public static function overrides(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        try {
            if (! Schema::hasTable('watcher_settings')) {
                return self::$cache = [];
            }

            $row = WatcherSetting::query()->find(1);

            return self::$cache = $row !== null ? (array) $row->data : [];
        } catch (Throwable) {
            return self::$cache = [];
        }
    }

    /**
     * Merge the stored overrides into the live config.
     */
    public static function apply(): void
    {
        $overrides = self::overrides();

        if ($overrides === []) {
            return;
        }

        foreach (self::KEYS as $key) {
            if (! array_key_exists($key, $overrides)) {
                continue;
            }

            if ($key === 'watchers') {
                config(['watcher.watchers' => array_merge(
                    (array) config('watcher.watchers', []),
                    (array) $overrides['watchers'],
                )]);

                continue;
            }

            config(["watcher.{$key}" => $overrides[$key]]);
        }
    }

    /**
     * Persist a new set of overrides, then re-apply them to the live config.
     *
     * @param  array<string, mixed>  $values
     */
    public static function save(array $values): void
    {
        $clean = array_intersect_key($values, array_flip(self::KEYS));

        WatcherSetting::query()->updateOrCreate(['id' => 1], ['data' => $clean]);

        self::$cache = null;
        self::apply();
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
