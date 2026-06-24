<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire;

use Arkhe\Watcher\Livewire\Concerns\HasPeriodFilter;
use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\EntryMarkdown;
use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Page de détail dédiée pour une entry watcher (route
 * `/administration/watcher/entries/{uuid}`).
 *
 * Remplace l'ancienne modale Flux qui souffrait d'un bug de re-render
 * (le portail Web Component ne reprend pas le morph Livewire quand
 * l'utilisateur switche d'entry). Une page dédiée résout :
 *  - le rendu visuel (un GET = un mount Livewire complet)
 *  - le partage : l'URL contient l'uuid, on peut envoyer un lien direct
 *    à un coéquipier ou le coller dans un canal de chat
 *  - le scroll naturel pour les grosses entries (stack trace + queries)
 */
class EntryDetail extends Component
{
    use HasPeriodFilter;

    #[Locked]
    public string $uuid;

    public function mount(string $uuid): void
    {
        $this->uuid = $uuid;
    }

    #[Computed]
    public function entry(): WatcherEntry
    {
        $entry = Watch::withoutRecording(
            fn (): ?WatcherEntry => WatcherEntry::query()->where('uuid', $this->uuid)->first()
        );

        if ($entry === null) {
            throw new NotFoundHttpException();
        }

        return $entry;
    }

    /**
     * @return Collection<int, WatcherEntry>
     */
    #[Computed]
    public function relatedQueries(): Collection
    {
        if ($this->entry->type !== 'request' || $this->entry->batch_id === null) {
            return new Collection();
        }

        return Watch::withoutRecording(
            fn (): Collection => WatcherEntry::query()
                ->where('batch_id', $this->entry->batch_id)
                ->ofType(EntryType::Query)
                ->orderBy('id')
                ->get()
        );
    }

    #[Computed]
    public function markdown(): string
    {
        return EntryMarkdown::forEntry($this->entry);
    }

    /**
     * Route de retour vers la liste correspondant au type d'entry. Permet
     * un bouton « Retour » contextualisé (depuis une exception on revient
     * à la liste des exceptions, pas à l'overview).
     */
    #[Computed]
    public function backRoute(): string
    {
        return match ($this->entry->type) {
            'request' => 'arkhe.watcher.requests',
            'exception' => 'arkhe.watcher.exceptions',
            'query' => 'arkhe.watcher.queries',
            'issue' => 'arkhe.watcher.issues',
            'job' => 'arkhe.watcher.jobs',
            'command' => 'arkhe.watcher.commands',
            'schedule' => 'arkhe.watcher.schedule',
            'log' => 'arkhe.watcher.logs',
            'mail' => 'arkhe.watcher.mail',
            default => 'arkhe.watcher.index',
        };
    }

    public function render(): View
    {
        return view('arkhe-watcher::livewire.entry-detail', [
            'entry' => $this->entry,
            'queries' => $this->relatedQueries,
            'markdown' => $this->markdown,
            'backRoute' => $this->backRoute,
        ])->layout((string) config('arkhe.admin.layout', config('arkhe.layout', 'arkhe::layouts.app')));
    }
}
