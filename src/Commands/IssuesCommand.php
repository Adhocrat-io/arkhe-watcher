<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Commands;

use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\EntryType;
use Illuminate\Console\Command;

/**
 * Prints recent query-health issues (N+1, missing index), grouped by
 * fingerprint with occurrence counts — the in-app equivalent of
 * `cardinal:report`.
 */
class IssuesCommand extends Command
{
    protected $signature = 'arkhe:watcher:issues
        {--kind= : Filter by kind: n_plus_one or missing_index}
        {--hours=24 : Look back this many hours}';

    protected $description = 'Report recent database query-health issues (N+1, missing index).';

    public function handle(): int
    {
        $query = WatcherEntry::query()
            ->ofType(EntryType::Issue)
            ->where('created_at', '>=', now()->subHours((int) $this->option('hours')));

        if (($kind = $this->option('kind')) !== null) {
            $query->where('content->kind', $kind);
        }

        $groups = $query
            ->selectRaw('family_hash, max(id) as last_id, count(*) as occurrences, max(created_at) as last_seen')
            ->groupBy('family_hash')
            ->orderByDesc('occurrences')
            ->get();

        if ($groups->isEmpty()) {
            $this->components->info('No query-health issues recorded in the window. 🎉');

            return self::SUCCESS;
        }

        $entries = WatcherEntry::query()
            ->whereIn('id', $groups->pluck('last_id'))
            ->get()
            ->keyBy('id');

        $rows = $groups->map(function ($group) use ($entries): array {
            /** @var WatcherEntry|null $entry */
            $entry = $entries[$group->last_id] ?? null;
            $kind = (string) ($entry?->data('kind') ?? '');

            $problem = $kind === 'missing_index'
                ? $entry?->data('table').'.'.$entry?->data('column')
                : \Illuminate\Support\Str::limit((string) $entry?->data('sql'), 70);

            return [$kind, (string) $problem, (int) $group->occurrences];
        })->all();

        $this->table(['Kind', 'Problem', 'Occurrences'], $rows);

        $this->components->info($groups->sum('occurrences').' occurrence(s) across '.$groups->count().' issue(s). Run arkhe:watcher:analyze <uuid> for an AI fix.');

        return self::SUCCESS;
    }
}
