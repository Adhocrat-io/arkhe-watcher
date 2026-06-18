<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire;

use Arkhe\Watcher\Livewire\Concerns\WatcherPage;
use Arkhe\Watcher\Support\EntryType;

class Commands extends WatcherPage
{
    protected function entryType(): EntryType
    {
        return EntryType::Command;
    }

    protected function view(): string
    {
        return 'arkhe-watcher::livewire.commands';
    }
}
