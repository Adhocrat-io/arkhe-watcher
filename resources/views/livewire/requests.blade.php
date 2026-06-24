<div class="flex h-full w-full flex-1 flex-col gap-6" @if($this->pollInterval()) wire:poll.{{ $this->pollInterval() }} @endif>

    @include('arkhe-watcher::partials.header', ['title' => __('arkhe-watcher::watcher.requests.title')])

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            placeholder="{{ __('arkhe-watcher::watcher.search') }}"
            class="max-w-md"
        />

        <flux:checkbox
            wire:model.live="slowOnly"
            :label="__('arkhe-watcher::watcher.requests.slow_only', ['threshold' => (int) config('watcher.slow.request', 1000)])"
        />
    </div>

    @if($slowOnly)
        <flux:callout variant="warning" icon="bolt">
            <flux:callout.heading>{{ __('arkhe-watcher::watcher.requests.slow_filter_active') }}</flux:callout.heading>
            <flux:callout.text>
                {{ __('arkhe-watcher::watcher.requests.slow_filter_hint', ['threshold' => (int) config('watcher.slow.request', 1000)]) }}
            </flux:callout.text>
        </flux:callout>
    @endif

    <flux:table :paginate="$entries">
        <flux:table.columns>
            <flux:table.column>{{ __('arkhe-watcher::watcher.columns.time') }}</flux:table.column>
            <flux:table.column>{{ __('arkhe-watcher::watcher.field.method') }}</flux:table.column>
            <flux:table.column>{{ __('arkhe-watcher::watcher.field.uri') }}</flux:table.column>
            <flux:table.column>{{ __('arkhe-watcher::watcher.field.status') }}</flux:table.column>
            <flux:table.column align="end">{{ __('arkhe-watcher::watcher.field.duration') }}</flux:table.column>
            <flux:table.column align="end">{{ __('arkhe-watcher::watcher.columns.actions') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse($entries as $entry)
                <flux:table.row :key="$entry->uuid" class="cursor-pointer" wire:click="showDetail('{{ $entry->uuid }}')">
                    <flux:table.cell class="whitespace-nowrap text-zinc-500">{{ $entry->created_at?->diffForHumans() }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" color="zinc">{{ $entry->data('method') }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell variant="strong" class="font-mono">{{ $entry->data('uri') }}</flux:table.cell>
                    <flux:table.cell>
                        @php($status = (int) $entry->data('status'))
                        <flux:badge size="sm" :color="$status >= 500 ? 'red' : ($status >= 400 ? 'amber' : 'green')">{{ $status }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell align="end" class="font-mono {{ $entry->data('slow') ? 'text-amber-600 dark:text-amber-400' : '' }}">
                        @if($entry->data('slow'))
                            <span title="{{ __('arkhe-watcher::watcher.requests.slow_reason', [
                                'duration' => (int) $entry->data('duration'),
                                'threshold' => (int) config('watcher.slow.request', 1000),
                            ]) }}">
                                {{ $entry->data('duration') }} ms ⚠
                            </span>
                        @else
                            {{ $entry->data('duration') }} ms
                        @endif
                    </flux:table.cell>
                    <flux:table.cell align="end">
                        <flux:button size="sm" variant="ghost" icon="eye" wire:click.stop="showDetail('{{ $entry->uuid }}')" />
                    </flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="6" align="center" class="!py-10 text-zinc-500">
                        {{ __('arkhe-watcher::watcher.empty') }}
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    @include('arkhe-watcher::partials.detail')
</div>
