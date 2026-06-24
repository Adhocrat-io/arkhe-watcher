<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire\Concerns;

use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\EntryMarkdown;
use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Shared behaviour for every list page: a time-range filter, a free-text
 * search, pagination, a detail flyout, layout resolution and — crucially —
 * read wrapping so the dashboard's own queries are never recorded as entries.
 */
abstract class WatcherPage extends Component
{
    use HasPeriodFilter;
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    /** UUID of the entry shown in the detail flyout, if any. */
    public ?string $selectedUuid = null;

    /** Drives the detail flyout's open state. */
    public bool $showDetailModal = false;

    /**
     * The entry type this page lists.
     */
    abstract protected function entryType(): EntryType;

    /**
     * Blade view backing this page (under the `arkhe-watcher::livewire` namespace).
     */
    abstract protected function view(): string;

    /**
     * Default page render: a paginated, period-scoped list plus the detail
     * flyout. Pages with extra data (Overview, Exceptions) override this.
     */
    public function render(): View
    {
        return view($this->view(), [
            'entries' => $this->paginateEntries($this->baseQuery()),
            'entry'   => $this->selectedEntry(),
        ])->layout($this->layout());
    }

    public function updatedPeriod(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Base query for this page, scoped to type, period and search.
     */
    protected function baseQuery(): Builder
    {
        $query = WatcherEntry::query()
            ->ofType($this->entryType())
            ->latest('id');

        if (($minutes = $this->periodMinutes()) !== null) {
            $query->withinMinutes($minutes);
        }

        if ($this->search !== '') {
            $query->where('content', 'like', '%'.$this->search.'%');
        }

        return $query;
    }

    /**
     * Paginate a query without the read being recorded by the query watcher.
     *
     * @return LengthAwarePaginator<int, WatcherEntry>
     */
    protected function paginateEntries(Builder $query): LengthAwarePaginator
    {
        return Watch::withoutRecording(
            fn (): LengthAwarePaginator => $query->paginate((int) config('watcher.per_page', 25))
        );
    }

    public function showDetail(string $uuid): void
    {
        $this->selectedUuid = $uuid;
        $this->showDetailModal = true;
    }

    /**
     * Renvoie le markdown de l'entry actuellement sélectionnée. Appelé via
     * `$wire.currentEntryMarkdown()` côté front au moment du clic sur le
     * bouton « Copier en markdown ». On ne pré-rend pas le payload dans le
     * DOM parce que `<flux:modal>` agit comme un portail Flux que le morph
     * Livewire ne met pas à jour à chaque changement d'entry — il faut
     * tirer la valeur fraîche depuis le server.
     */
    public function currentEntryMarkdown(): string
    {
        return Watch::withoutRecording(
            fn (): string => EntryMarkdown::forEntry($this->selectedEntry())
        );
    }

    public function closeDetail(): void
    {
        $this->selectedUuid = null;
        $this->showDetailModal = false;
    }

    protected function selectedEntry(): ?WatcherEntry
    {
        if ($this->selectedUuid === null) {
            return null;
        }

        return Watch::withoutRecording(
            fn (): ?WatcherEntry => WatcherEntry::query()->where('uuid', $this->selectedUuid)->first()
        );
    }
}
