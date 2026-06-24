<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire;

use Arkhe\Watcher\Livewire\Concerns\WatcherPage;
use Arkhe\Watcher\Support\EntryType;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class Requests extends WatcherPage
{
    /**
     * Filtre booléen pour ne montrer que les requêtes flaggées "slow"
     * (durée >= `watcher.slow.request`). Persistant dans l'URL pour que
     * le lien depuis la carte « Requêtes lentes » de l'Overview soit
     * partageable et conserve le filtre au refresh.
     */
    #[Url(as: 'slow', except: false, history: true)]
    public bool $slowOnly = false;

    public function updatedSlowOnly(): void
    {
        $this->resetPage();
    }

    protected function entryType(): EntryType
    {
        return EntryType::Request;
    }

    protected function view(): string
    {
        return 'arkhe-watcher::livewire.requests';
    }

    protected function baseQuery(): Builder
    {
        $query = parent::baseQuery();

        if ($this->slowOnly) {
            $query->where('content->slow', true);
        }

        return $query;
    }
}
