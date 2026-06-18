<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Commands;

use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\EntryType;
use Illuminate\Console\Command;

class PruneCommand extends Command
{
    protected $signature = 'arkhe:watcher:prune {--hours= : Prune everything older than this many hours, ignoring per-type retention}';

    protected $description = 'Delete watcher entries older than the configured retention window.';

    public function handle(): int
    {
        if (($hours = $this->option('hours')) !== null) {
            $cutoff = now()->subHours((int) $hours);
            $deleted = WatcherEntry::query()->where('created_at', '<', $cutoff)->delete();

            $this->components->info("Pruned {$deleted} watcher entries older than {$hours}h.");

            return self::SUCCESS;
        }

        $default = (int) config('watcher.retention_days', 7);
        /** @var array<string, int> $overrides */
        $overrides = (array) config('watcher.retention_overrides', []);

        $total = 0;

        foreach (EntryType::cases() as $type) {
            $days = (int) ($overrides[$type->value] ?? $default);

            if ($days <= 0) {
                continue;
            }

            $deleted = WatcherEntry::query()
                ->ofType($type)
                ->where('created_at', '<', now()->subDays($days))
                ->delete();

            $total += $deleted;
        }

        $this->components->info("Pruned {$total} watcher entries.");

        return self::SUCCESS;
    }
}
