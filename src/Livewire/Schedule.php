<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire;

use Arkhe\Watcher\Livewire\Concerns\WatcherPage;
use Arkhe\Watcher\Support\EntryType;

class Schedule extends WatcherPage
{
    protected function entryType(): EntryType
    {
        return EntryType::Schedule;
    }

    protected function view(): string
    {
        return 'arkhe-watcher::livewire.schedule';
    }
}
