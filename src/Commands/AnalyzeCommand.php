<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Commands;

use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\Ai\QueryDoctor;
use Illuminate\Console\Command;
use Throwable;

/**
 * AI diagnosis + fix for a single issue or query entry — the in-app equivalent
 * of `cardinal:analyze` / `cardinal:fix`. Opt-in (requires `watcher.ai`).
 */
class AnalyzeCommand extends Command
{
    protected $signature = 'arkhe:watcher:analyze {uuid : UUID of an issue or query entry}';

    protected $description = 'Ask Claude to diagnose a query-health issue and suggest a fix.';

    public function handle(QueryDoctor $doctor): int
    {
        if (! $doctor->enabled()) {
            $this->components->error('AI analysis is disabled. Set WATCHER_AI_ENABLED=true and provide an API key (watcher.ai.api_key).');

            return self::FAILURE;
        }

        $entry = WatcherEntry::query()->where('uuid', $this->argument('uuid'))->first();

        if ($entry === null) {
            $this->components->error('No watcher entry found for that UUID.');

            return self::FAILURE;
        }

        $this->components->info('Analyzing with '.config('watcher.ai.model', 'claude-opus-4-8').'…');

        try {
            $suggestion = $doctor->analyze($entry->content);
        } catch (Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->line($suggestion);
        $this->newLine();

        return self::SUCCESS;
    }
}
