<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Commands;

use Arkhe\Watcher\Models\WatcherEntry;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;

class ClearCommand extends Command
{
    protected $signature = 'arkhe:watcher:clear {--force : Skip the confirmation prompt}';

    protected $description = 'Delete every watcher entry (truncate the monitoring table).';

    public function handle(): int
    {
        if (! $this->option('force') && ! confirm('Delete ALL recorded watcher entries?', default: false)) {
            $this->components->warn('Aborted.');

            return self::SUCCESS;
        }

        WatcherEntry::query()->truncate();

        $this->components->info('Watcher entries cleared.');

        return self::SUCCESS;
    }
}
