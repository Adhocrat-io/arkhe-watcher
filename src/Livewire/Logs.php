<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire;

use Arkhe\Watcher\Livewire\Concerns\WatcherPage;
use Arkhe\Watcher\Support\EntryType;
use Illuminate\Contracts\View\View;

class Logs extends WatcherPage
{
    /** Filter by log level ('' = all). */
    public string $level = '';

    public function updatedLevel(): void
    {
        $this->resetPage();
    }

    protected function entryType(): EntryType
    {
        return EntryType::Log;
    }

    protected function view(): string
    {
        return 'arkhe-watcher::livewire.logs';
    }

    public function render(): View
    {
        $query = $this->baseQuery();

        if ($this->level !== '') {
            $query->where('content->level', $this->level);
        }

        return view($this->view(), [
            'entries' => $this->paginateEntries($query),
            'entry'   => $this->selectedEntry(),
            'levels'  => ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'],
        ])->layout($this->layout());
    }
}
