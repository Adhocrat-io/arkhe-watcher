{{--
    Page détail d'une entry watcher. Reprend le contenu de l'ancienne modale
    mais en plein écran : pas de portail Flux donc pas de bug de re-render,
    URL partageable, scroll naturel.
--}}
<div class="flex h-full w-full flex-1 flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <flux:button
                size="sm"
                variant="ghost"
                icon="arrow-left"
                :href="route($backRoute)"
                wire:navigate
            >
                {{ __('arkhe-watcher::watcher.detail.back') }}
            </flux:button>
            <div class="flex items-center gap-2">
                <flux:icon
                    :name="\Arkhe\Watcher\Support\EntryType::from($entry->type)->icon()"
                    class="size-5 text-zinc-400"
                />
                <flux:heading size="xl">{{ __('arkhe-watcher::watcher.detail.title') }}</flux:heading>
            </div>
        </div>

        <div
            x-data="{
                copied: false,
                async copy() {
                    const payload = @js($markdown);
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
                size="sm"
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
        {{ $entry->created_at?->format('Y-m-d H:i:s') }} · {{ $entry->type }} · {{ $entry->uuid }}
    </flux:text>

    <div class="rounded-lg border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
        <dl class="grid grid-cols-1 gap-3 md:grid-cols-2">
            @foreach($entry->content as $key => $value)
                @php
                    $label = __('arkhe-watcher::watcher.field.'.$key);
                    $label = \Illuminate\Support\Str::startsWith($label, 'arkhe-watcher::') ? \Illuminate\Support\Str::headline($key) : $label;
                @endphp
                <div class="@if(is_array($value)) md:col-span-2 @endif">
                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-400">{{ $label }}</dt>
                    <dd class="mt-1 break-words text-sm">
                        @if(is_array($value))
                            <pre class="overflow-x-auto whitespace-pre-wrap rounded-md bg-zinc-100 p-3 text-xs dark:bg-zinc-800">{{ json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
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
    </div>

    @if($queries->isNotEmpty())
        @php
            $totalMs = round((float) $queries->sum(fn ($q) => (float) ($q->content['time'] ?? 0)), 2);
        @endphp
        <div class="rounded-lg border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
            <flux:heading size="lg" class="mb-4">
                {{ __('arkhe-watcher::watcher.detail.queries_heading', [
                    'count' => $queries->count(),
                    'total' => $totalMs,
                ]) }}
            </flux:heading>

            <ul class="space-y-3">
                @foreach($queries as $query)
                    @php
                        $time = (float) ($query->content['time'] ?? 0);
                        $slow = ! empty($query->content['slow']);
                        $sql = (string) ($query->content['normalized'] ?? $query->content['sql'] ?? '?');
                    @endphp
                    <li class="rounded-md border border-zinc-200 p-3 text-xs dark:border-zinc-800">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <flux:badge size="sm" :color="$slow ? 'amber' : 'zinc'">
                                {{ $time }} ms
                                @if($slow) ⚠ @endif
                            </flux:badge>
                            <span class="text-zinc-400">{{ $query->content['connection'] ?? 'default' }}</span>
                        </div>
                        <pre class="overflow-x-auto whitespace-pre-wrap break-words font-mono text-[11px] leading-snug">{{ $sql }}</pre>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
