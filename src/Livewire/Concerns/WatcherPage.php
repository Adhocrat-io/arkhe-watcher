<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire\Concerns;

use Arkhe\Watcher\Models\WatcherEntry;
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
 * search, pagination, navigation toward the dedicated entry detail page,
 * layout resolution and — crucially — read wrapping so the dashboard's own
 * queries are never recorded as entries.
 */
abstract class WatcherPage extends Component
{
    use HasPeriodFilter;
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    /**
     * Legacy : utilisés par {@see \Arkhe\Watcher\Livewire\Issues} qui garde
     * son propre flyout pour l'analyse IA. Les autres listings ont migré
     * vers la page détail dédiée ({@see \Arkhe\Watcher\Livewire\EntryDetail})
     * et n'utilisent plus ces propriétés.
     */
    public ?string $selectedUuid = null;

    public bool $showDetailModal = false;

    public function showDetail(string $uuid): void
    {
        $this->selectedUuid = $uuid;
        $this->showDetailModal = true;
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

    /**
     * The entry type this page lists.
     */
    abstract protected function entryType(): EntryType;

    /**
     * Blade view backing this page (under the `arkhe-watcher::livewire` namespace).
     */
    abstract protected function view(): string;

    /**
     * Default page render: a paginated, period-scoped list. Pages with
     * extra data (Overview, Exceptions) override this.
     */
    public function render(): View
    {
        return view($this->view(), [
            'entries' => $this->paginateEntries($this->baseQuery()),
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

    /**
     * Wire navigate vers la page détail dédiée — déclenché par `wire:click`
     * sur chaque row du tableau. Préféré à un `<a wire:navigate>` sur le
     * `<flux:table.row>` qui n'accepte pas d'attribut href natif. Type de
     * retour `void` plutôt que `Redirector` parce que Livewire 4
     * déclenche la navigation côté front via un event, pas via le return.
     */
    public function navigateToEntry(string $uuid): void
    {
        $this->redirectRoute('arkhe.watcher.entry.show', ['uuid' => $uuid], navigate: true);
    }
}
