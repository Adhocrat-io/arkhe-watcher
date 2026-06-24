{{--
    Generic entry detail flyout. Expects $entry (WatcherEntry|null) in scope.

    Includes a "Copy as markdown" button that serializes the whole entry
    (metadata + every content field, including stack traces formatted as code
    fences) to the clipboard — designed so the user can paste a complete
    problem report into an external AI for analysis / fix suggestions.
--}}
@php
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

    $watcherMarkdownPayload = $watcherMarkdownLines->implode("\n");
@endphp

<flux:modal
    wire:model="showDetailModal"
    name="watcher-detail"
    variant="flyout"
    position="right"
    class="w-full max-w-3xl"
>
    @if($entry)
        <div class="space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-2">
                    <flux:icon
                        :name="\Arkhe\Watcher\Support\EntryType::from($entry->type)->icon()"
                        class="size-5 text-zinc-400"
                    />
                    <flux:heading size="lg">{{ __('arkhe-watcher::watcher.detail.title') }}</flux:heading>
                </div>

                {{--
                    `wire:key` ancré sur l'UUID de l'entry pour que Livewire
                    démolisse et reconstruise le composant Alpine dès qu'on
                    ouvre une autre entry. Sans ça, Alpine garde le `payload`
                    de la première entry vue (l'expression `x-data` n'est
                    évaluée qu'au mount) et le bouton « Copier » copie la
                    mauvaise entrée.
                --}}
                <div
                    wire:key="watcher-detail-md-{{ $entry->uuid }}"
                    x-data="{
                        payload: @js($watcherMarkdownPayload),
                        copied: false,
                        copy() {
                            if (! navigator.clipboard) {
                                const ta = document.createElement('textarea');
                                ta.value = this.payload;
                                document.body.appendChild(ta);
                                ta.select();
                                document.execCommand('copy');
                                document.body.removeChild(ta);
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                                return;
                            }
                            navigator.clipboard.writeText(this.payload).then(() => {
                                this.copied = true;
                                setTimeout(() => this.copied = false, 2000);
                            });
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
                    @php($label = __('arkhe-watcher::watcher.field.'.$key))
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
        </div>
    @endif
</flux:modal>
