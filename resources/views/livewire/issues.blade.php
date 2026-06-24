<div class="flex h-full w-full flex-1 flex-col gap-6" @if($this->pollInterval()) wire:poll.{{ $this->pollInterval() }} @endif>

    @include('arkhe-watcher::partials.header', ['title' => __('arkhe-watcher::watcher.issues.title')])

    <div class="flex flex-wrap items-center gap-3">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            placeholder="{{ __('arkhe-watcher::watcher.search') }}"
            class="max-w-md"
        />
        <flux:select wire:model.live="kind" class="w-56" placeholder="{{ __('arkhe-watcher::watcher.issues.all_kinds') }}">
            <flux:select.option value="">{{ __('arkhe-watcher::watcher.issues.all_kinds') }}</flux:select.option>
            @foreach($kinds as $k)
                <flux:select.option value="{{ $k }}">{{ __('arkhe-watcher::watcher.issues.kinds.'.$k) }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <flux:table :paginate="$groups">
        <flux:table.columns>
            <flux:table.column>{{ __('arkhe-watcher::watcher.issues.kind') }}</flux:table.column>
            <flux:table.column>{{ __('arkhe-watcher::watcher.issues.problem') }}</flux:table.column>
            <flux:table.column align="center">{{ __('arkhe-watcher::watcher.exceptions.occurrences') }}</flux:table.column>
            <flux:table.column align="end">{{ __('arkhe-watcher::watcher.exceptions.last_seen') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse($groups as $group)
                @php($entry = $entries[$group->last_id] ?? null)
                @continue($entry === null)
                @php($kindValue = (string) $entry->data('kind'))
                <flux:table.row :key="$group->last_id" class="cursor-pointer" wire:click="navigateToEntry('{{ $entry->uuid }}')">
                    <flux:table.cell>
                        <flux:badge size="sm" :color="$kindValue === 'n_plus_one' ? 'red' : 'amber'">
                            {{ __('arkhe-watcher::watcher.issues.kinds.'.$kindValue) }}
                        </flux:badge>
                    </flux:table.cell>
                    <flux:table.cell variant="strong" class="max-w-xl truncate font-mono text-xs">
                        @if($kindValue === 'missing_index')
                            {{ $entry->data('table') }}.{{ $entry->data('column') }}
                        @else
                            {{ $entry->data('sql') }}
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="center">
                        <flux:badge size="sm" color="zinc">{{ $group->occurrences }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell align="end" class="whitespace-nowrap text-zinc-500">
                        {{ \Illuminate\Support\Carbon::parse($group->last_seen)->diffForHumans() }}
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4" align="center" class="!py-10 text-zinc-500">
                        {{ __('arkhe-watcher::watcher.issues.empty') }}
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    {{-- Detail flyout with optional AI diagnosis --}}
    <flux:modal wire:model="showDetailModal" name="watcher-issue" variant="flyout" position="right" class="w-full max-w-3xl">
        @if($entry)
            <div class="space-y-4">
                <div class="flex items-center gap-2">
                    <flux:icon name="exclamation-triangle" class="size-5 text-amber-500" />
                    <flux:heading size="lg">{{ __('arkhe-watcher::watcher.issues.kinds.'.$entry->data('kind')) }}</flux:heading>
                </div>

                <dl class="grid grid-cols-1 gap-3">
                    @foreach($entry->content as $key => $value)
                        @php($label = __('arkhe-watcher::watcher.field.'.$key))
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-zinc-400">
                                {{ \Illuminate\Support\Str::startsWith($label, 'arkhe-watcher::') ? \Illuminate\Support\Str::headline($key) : $label }}
                            </dt>
                            <dd class="mt-1 break-words font-mono text-sm">
                                {{ is_scalar($value) ? $value : json_encode($value) }}
                            </dd>
                        </div>
                    @endforeach
                </dl>

                <flux:separator />

                @if($aiEnabled)
                    <div class="space-y-3">
                        <flux:button wire:click="analyze" icon="sparkles" variant="primary" size="sm" wire:loading.attr="disabled" wire:target="analyze">
                            <span wire:loading.remove wire:target="analyze">{{ __('arkhe-watcher::watcher.issues.analyze') }}</span>
                            <span wire:loading wire:target="analyze">{{ __('arkhe-watcher::watcher.issues.analyzing') }}</span>
                        </flux:button>

                        @if($aiResult)
                            <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 text-sm dark:border-zinc-800 dark:bg-zinc-900">
                                <div class="whitespace-pre-wrap font-sans leading-relaxed">{{ $aiResult }}</div>
                            </div>
                        @endif
                    </div>
                @else
                    <flux:text class="text-zinc-500">{{ __('arkhe-watcher::watcher.issues.ai_disabled') }}</flux:text>
                @endif
            </div>
        @endif
    </flux:modal>
</div>
