<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire;

use Arkhe\Watcher\Livewire\Concerns\WatcherPage;
use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\EntryType;
use Illuminate\Contracts\View\View;

class Queries extends WatcherPage
{
    /** Show only queries flagged slow. */
    public bool $slowOnly = false;

    public function updatedSlowOnly(): void
    {
        $this->resetPage();
    }

    protected function entryType(): EntryType
    {
        return EntryType::Query;
    }

    protected function view(): string
    {
        return 'arkhe-watcher::livewire.queries';
    }

    public function render(): View
    {
        $query = $this->baseQuery();

        if ($this->slowOnly) {
            $query->where('content->slow', true);
        }

        return view($this->view(), [
            'entries' => $this->paginateEntries($query),
            'entry'   => $this->selectedEntry(),
        ])->layout($this->layout());
    }
}
