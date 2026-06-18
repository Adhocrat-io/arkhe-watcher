<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire;

use Arkhe\Watcher\Livewire\Concerns\WatcherPage;
use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\View\View;

/**
 * Exceptions are grouped by fingerprint (class + origin) so recurrences
 * collapse into one row with an occurrence count and last-seen timestamp —
 * the way you actually want to read errors.
 */
class Exceptions extends WatcherPage
{
    protected function entryType(): EntryType
    {
        return EntryType::Exception;
    }

    protected function view(): string
    {
        return 'arkhe-watcher::livewire.exceptions';
    }

    public function render(): View
    {
        $base = WatcherEntry::query()->ofType(EntryType::Exception);

        if (($minutes = $this->periodMinutes()) !== null) {
            $base->withinMinutes($minutes);
        }

        if ($this->search !== '') {
            $base->where('content', 'like', '%'.$this->search.'%');
        }

        $grouped = (clone $base)
            ->selectRaw('family_hash, max(id) as last_id, count(*) as occurrences, max(created_at) as last_seen')
            ->groupBy('family_hash')
            ->orderByDesc('last_id');

        $groups = Watch::withoutRecording(
            fn () => $grouped->paginate((int) config('watcher.per_page', 25))
        );

        $ids = collect($groups->items())->pluck('last_id')->all();

        $entries = Watch::withoutRecording(
            fn () => WatcherEntry::query()->whereIn('id', $ids)->get()->keyBy('id')
        );

        return view($this->view(), [
            'groups'  => $groups,
            'entries' => $entries,
            'entry'   => $this->selectedEntry(),
        ])->layout($this->layout());
    }
}
