<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire;

use Arkhe\Watcher\Livewire\Concerns\WatcherPage;
use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\Ai\QueryDoctor;
use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;

/**
 * Query-health issues (N+1, missing index) derived by the analyzer, grouped by
 * fingerprint with occurrence counts. The detail flyout can request an
 * AI-generated diagnosis + fix when `watcher.ai` is enabled.
 */
class Issues extends WatcherPage
{
    /** Filter by issue kind ('' = all). */
    #[Url(as: 'kind', history: true)]
    public string $kind = '';

    /** AI diagnosis for the selected issue, if requested. */
    public ?string $aiResult = null;

    protected function entryType(): EntryType
    {
        return EntryType::Issue;
    }

    protected function view(): string
    {
        return 'arkhe-watcher::livewire.issues';
    }

    public function updatedKind(): void
    {
        $this->resetPage();
    }

    public function showDetail(string $uuid): void
    {
        parent::showDetail($uuid);
        $this->aiResult = null;
    }

    public function analyze(): void
    {
        $entry = $this->selectedEntry();

        if ($entry === null) {
            return;
        }

        try {
            $this->aiResult = app(QueryDoctor::class)->analyze($entry->content);
        } catch (\Throwable $e) {
            $this->aiResult = '⚠️ '.$e->getMessage();
        }
    }

    public function render(): View
    {
        $base = WatcherEntry::query()->ofType(EntryType::Issue);

        if (($minutes = $this->periodMinutes()) !== null) {
            $base->withinMinutes($minutes);
        }

        if ($this->search !== '') {
            $base->where('content', 'like', '%'.$this->search.'%');
        }

        if ($this->kind !== '') {
            $base->where('content->kind', $this->kind);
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
            'groups'    => $groups,
            'entries'   => $entries,
            'entry'     => $this->selectedEntry(),
            'aiEnabled' => app(QueryDoctor::class)->enabled(),
            'kinds'     => ['n_plus_one', 'missing_index'],
        ])->layout($this->layout());
    }
}
