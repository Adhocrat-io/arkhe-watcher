<div class="flex h-full w-full flex-1 flex-col gap-6" @if($this->pollInterval()) wire:poll.{{ $this->pollInterval() }} @endif>

    @include('arkhe-watcher::partials.header', ['title' => __('arkhe-watcher::watcher.commands.title')])

    <flux:input
        wire:model.live.debounce.300ms="search"
        icon="magnifying-glass"
        placeholder="{{ __('arkhe-watcher::watcher.search') }}"
        class="max-w-md"
    />

    <flux:table :paginate="$entries">
        <flux:table.columns>
            <flux:table.column>{{ __('arkhe-watcher::watcher.columns.time') }}</flux:table.column>
            <flux:table.column>{{ __('arkhe-watcher::watcher.field.command') }}</flux:table.column>
            <flux:table.column>{{ __('arkhe-watcher::watcher.field.exit_code') }}</flux:table.column>
            <flux:table.column align="end">{{ __('arkhe-watcher::watcher.field.duration') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse($entries as $entry)
                <flux:table.row :key="$entry->uuid" class="cursor-pointer" wire:click="showDetail('{{ $entry->uuid }}')">
                    <flux:table.cell class="whitespace-nowrap text-zinc-500">{{ $entry->created_at?->diffForHumans() }}</flux:table.cell>
                    <flux:table.cell variant="strong" class="font-mono text-xs">{{ $entry->data('command') }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" :color="$entry->data('status') === 'ok' ? 'green' : 'red'">{{ $entry->data('exit_code') }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell align="end" class="font-mono">{{ $entry->data('duration') !== null ? $entry->data('duration').' ms' : '—' }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="4" align="center" class="!py-10 text-zinc-500">
                        {{ __('arkhe-watcher::watcher.empty') }}
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    @include('arkhe-watcher::partials.detail')
</div>
