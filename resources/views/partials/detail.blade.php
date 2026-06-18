{{-- Generic entry detail flyout. Expects $entry (WatcherEntry|null) in scope. --}}
<flux:modal
    wire:model="showDetailModal"
    name="watcher-detail"
    variant="flyout"
    position="right"
    class="w-full max-w-3xl"
>
    @if($entry)
        <div class="space-y-4">
            <div class="flex items-center gap-2">
                <flux:icon
                    :name="\Arkhe\Watcher\Support\EntryType::from($entry->type)->icon()"
                    class="size-5 text-zinc-400"
                />
                <flux:heading size="lg">{{ __('arkhe-watcher::watcher.detail.title') }}</flux:heading>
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
