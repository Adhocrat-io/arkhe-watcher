{{--
    Generic entry detail flyout. Expects $entry (WatcherEntry|null) in scope.

    Includes a "Copy as markdown" button that serializes the whole entry
    (metadata + every content field, including stack traces formatted as code
    fences) to the clipboard — designed so the user can paste a complete
    problem report into an external AI for analysis / fix suggestions.

    For `request` entries, an additional « Queries » section lists every SQL
    query captured during the same lifecycle (matched by `batch_id`) with its
    duration. The markdown payload includes them too so the AI sees the SQL
    profile alongside the request timing.
--}}
@php
    // Queries corrélées par batch_id pour les requests — donne le profil SQL
    // complet de la requête. Pas pertinent pour les autres types d'entry.
    $watcherRelatedQueries = collect();
    if ($entry !== null && $entry->type === 'request' && $entry->batch_id !== null) {
        $watcherRelatedQueries = \Arkhe\Watcher\Watch::withoutRecording(
            fn () => \Arkhe\Watcher\Models\WatcherEntry::query()
                ->where('batch_id', $entry->batch_id)
                ->ofType(\Arkhe\Watcher\Support\EntryType::Query)
                ->orderBy('id')
                ->get()
        );
    }

    $watcherMarkdownLines = collect([
        '# '.__('arkhe-watcher::watcher.detail.title'),
        '',
        '- **'.__('Type').'**: `'.$entry?->type.'`',
        '- **'.__('Created at').'**: `'.$entry?->created_at?->format('Y-m-d H:i:s').'`',
        '- **UUID**: `'.$entry?->uuid.'`',
        '',
    ]);

    if ($entry !== null) {
        foreach ((array) $entry->content as $watcherKey => $watcherValue) {
            $watcherLabel = \Illuminate\Support\Str::headline((string) $watcherKey);
            $watcherMarkdownLines->push('## '.$watcherLabel);

            if (is_array($watcherValue) && $watcherKey === 'trace') {
                $watcherMarkdownLines->push('```text');
                foreach ($watcherValue as $watcherFrame) {
                    if (is_array($watcherFrame)) {
                        $watcherFrameLine = ($watcherFrame['file'] ?? '?').':'.($watcherFrame['line'] ?? '?');
                        if (! empty($watcherFrame['function'])) {
                            $watcherFrameLine .= ' — '.($watcherFrame['class'] ?? '').($watcherFrame['type'] ?? '').$watcherFrame['function'].'()';
                        }
                        $watcherMarkdownLines->push($watcherFrameLine);
                    } else {
                        $watcherMarkdownLines->push((string) $watcherFrame);
                    }
                }
                $watcherMarkdownLines->push('```');
            } elseif (is_array($watcherValue)) {
                $watcherMarkdownLines->push('```json');
                $watcherMarkdownLines->push(json_encode($watcherValue, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                $watcherMarkdownLines->push('```');
            } elseif (is_bool($watcherValue)) {
                $watcherMarkdownLines->push('`'.($watcherValue ? 'true' : 'false').'`');
            } elseif ($watcherValue === null || $watcherValue === '') {
                $watcherMarkdownLines->push('_—_');
            } elseif (\Illuminate\Support\Str::contains((string) $watcherValue, ["\n", '<', '{', '['])) {
                $watcherMarkdownLines->push('```');
                $watcherMarkdownLines->push((string) $watcherValue);
                $watcherMarkdownLines->push('```');
            } else {
                $watcherMarkdownLines->push('`'.$watcherValue.'`');
            }
            $watcherMarkdownLines->push('');
        }
    }

    if ($watcherRelatedQueries->isNotEmpty()) {
        $watcherTotalQueryMs = round((float) $watcherRelatedQueries->sum(fn ($q) => (float) ($q->content['time'] ?? 0)), 2);
        $watcherMarkdownLines->push('## '.__('arkhe-watcher::watcher.detail.queries_heading', [
            'count' => $watcherRelatedQueries->count(),
            'total' => $watcherTotalQueryMs,
        ]));
        $watcherMarkdownLines->push('');
        foreach ($watcherRelatedQueries as $watcherQuery) {
            $watcherQueryTime = (float) ($watcherQuery->content['time'] ?? 0);
            $watcherQuerySlow = ! empty($watcherQuery->content['slow']);
            $watcherQuerySql = (string) ($watcherQuery->content['normalized'] ?? $watcherQuery->content['sql'] ?? '?');
            $watcherMarkdownLines->push('- **'.$watcherQueryTime.' ms**'.($watcherQuerySlow ? ' ⚠' : '').' on `'.($watcherQuery->content['connection'] ?? 'default').'`');
            $watcherMarkdownLines->push('  ```sql');
            $watcherMarkdownLines->push('  '.$watcherQuerySql);
            $watcherMarkdownLines->push('  ```');
        }
        $watcherMarkdownLines->push('');
    }

    $watcherMarkdownPayload = $watcherMarkdownLines->implode("\n");
@endphp

<flux:modal
    wire:model="showDetailModal"
    wire:key="watcher-detail-modal-{{ $entry?->uuid ?? 'none' }}"
    name="watcher-detail"
    variant="flyout"
    position="right"
    class="w-full max-w-3xl"
>
    @if($entry)
        {{--
            `wire:key` ancré sur l'UUID pour forcer Livewire à REMPLACER ce
            sous-arbre quand on ouvre une autre entry, plutôt que de le
            morpher en place. Sans ça, le portail Flux du `<flux:modal>`
            préserve le DOM précédent — l'utilisateur clique sur une autre
            ligne du tableau, `$wire.selectedUuid` change côté server, mais
            le contenu visible de la modale reste figé sur la 1re entry.
            Le morph diff Livewire 4 reconnaît `wire:key` même hors
            `@foreach` et utilise la clé pour décider replace vs morph.
        --}}
        <div wire:key="watcher-detail-content-{{ $entry->uuid }}" class="space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-2">
                    <flux:icon
                        :name="\Arkhe\Watcher\Support\EntryType::from($entry->type)->icon()"
                        class="size-5 text-zinc-400"
                    />
                    <flux:heading size="lg">{{ __('arkhe-watcher::watcher.detail.title') }}</flux:heading>
                </div>

                {{--
                    Le payload markdown est pull-é depuis Livewire au moment
                    du clic via `$wire.currentEntryMarkdown()` — pas pré-rendu
                    dans le DOM. `<flux:modal>` agit comme un portail Flux UI
                    que le morph Livewire ne met pas à jour quand l'entry
                    change (le composant Alpine persiste, et la valeur d'un
                    attribut `data-*` rendu côté Blade reste figée).
                    En allant chercher la valeur via une RPC Livewire à
                    chaque clic, on est sûr d'avoir le markdown de l'entry
                    courante côté server, peu importe l'état du DOM.
                --}}
                <div
                    x-data="{
                        copied: false,
                        async copy() {
                            const payload = await this.$wire.currentEntryMarkdown();
                            if (! navigator.clipboard) {
                                const ta = document.createElement('textarea');
                                ta.value = payload;
                                document.body.appendChild(ta);
                                ta.select();
                                document.execCommand('copy');
                                document.body.removeChild(ta);
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                                return;
                            }
                            await navigator.clipboard.writeText(payload);
                            this.copied = true;
                            setTimeout(() => this.copied = false, 2000);
                        }
                    }"
                >
                    <flux:button
                        size="xs"
                        variant="ghost"
                        icon="clipboard-document"
                        @click="copy()"
                        x-bind:title="copied ? '{{ __('arkhe-watcher::watcher.detail.copy_done') }}' : '{{ __('arkhe-watcher::watcher.detail.copy_hint') }}'"
                    >
                        <span x-show="! copied">{{ __('arkhe-watcher::watcher.detail.copy') }}</span>
                        <span x-show="copied" x-cloak>{{ __('arkhe-watcher::watcher.detail.copy_done') }}</span>
                    </flux:button>
                </div>
            </div>

            <flux:text class="text-zinc-500">
                {{ $entry->created_at?->format('Y-m-d H:i:s') }} · {{ $entry->type }}
            </flux:text>

            <flux:separator />

            <dl class="grid grid-cols-1 gap-3">
                @foreach($entry->content as $key => $value)
                    @php
                        $label = __('arkhe-watcher::watcher.field.'.$key);
                    @endphp
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-zinc-400">
                            {{ \Illuminate\Support\Str::startsWith($label, 'arkhe-watcher::') ? \Illuminate\Support\Str::headline($key) : $label }}
                        </dt>
                        <dd class="mt-1 break-words text-sm">
                            @if(is_array($value))
                                <pre class="overflow-x-auto rounded-md bg-zinc-100 p-3 text-xs dark:bg-zinc-800">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                            @elseif(is_bool($value))
                                <flux:badge size="sm" :color="$value ? 'amber' : 'zinc'">{{ $value ? 'true' : 'false' }}</flux:badge>
                            @elseif($value === null || $value === '')
                                <span class="text-zinc-400">—</span>
                            @else
                                <span class="font-mono">{{ $value }}</span>
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>

            @if($watcherRelatedQueries->isNotEmpty())
                @php
                    $watcherTotalMs = round((float) $watcherRelatedQueries->sum(fn ($q) => (float) ($q->content['time'] ?? 0)), 2);
                @endphp
                <flux:separator />
                <div>
                    <flux:heading size="sm" class="mb-2">
                        {{ __('arkhe-watcher::watcher.detail.queries_heading', [
                            'count' => $watcherRelatedQueries->count(),
                            'total' => $watcherTotalMs,
                        ]) }}
                    </flux:heading>

                    <ul class="space-y-2">
                        @foreach($watcherRelatedQueries as $watcherQuery)
                            @php
                                $watcherQueryTime = (float) ($watcherQuery->content['time'] ?? 0);
                                $watcherQuerySlow = ! empty($watcherQuery->content['slow']);
                                $watcherQuerySql = (string) ($watcherQuery->content['normalized'] ?? $watcherQuery->content['sql'] ?? '?');
                            @endphp
                            <li class="rounded-md border border-zinc-200 p-3 text-xs dark:border-zinc-800">
                                <div class="mb-1 flex items-center justify-between gap-2">
                                    <flux:badge size="sm" :color="$watcherQuerySlow ? 'amber' : 'zinc'">
                                        {{ $watcherQueryTime }} ms
                                        @if($watcherQuerySlow) ⚠ @endif
                                    </flux:badge>
                                    <span class="text-zinc-400">{{ $watcherQuery->content['connection'] ?? 'default' }}</span>
                                </div>
                                <pre class="overflow-x-auto whitespace-pre-wrap break-words font-mono text-[11px] leading-snug">{{ $watcherQuerySql }}</pre>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif
</flux:modal>
