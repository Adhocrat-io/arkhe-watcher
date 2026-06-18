<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire;

use Arkhe\Watcher\Livewire\Concerns\WatcherPage;
use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\EntryType;
use Illuminate\Contracts\View\View;

class Jobs extends WatcherPage
{
    /** Show only failed jobs. */
    public bool $failedOnly = false;

    public function updatedFailedOnly(): void
    {
        $this->resetPage();
    }

    protected function entryType(): EntryType
    {
        return EntryType::Job;
    }

    protected function view(): string
    {
        return 'arkhe-watcher::livewire.jobs';
    }

    public function render(): View
    {
        $query = $this->baseQuery();

        if ($this->failedOnly) {
            $query->where('content->status', 'failed');
        }

        return view($this->view(), [
            'entries' => $this->paginateEntries($query),
            'entry'   => $this->selectedEntry(),
        ])->layout($this->layout());
    }
}
