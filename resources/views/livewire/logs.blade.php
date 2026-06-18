<div class="flex h-full w-full flex-1 flex-col gap-6" @if($this->pollInterval()) wire:poll.{{ $this->pollInterval() }} @endif>

    @include('arkhe-watcher::partials.header', ['title' => __('arkhe-watcher::watcher.logs.title')])

    <div class="flex flex-wrap items-center gap-3">
        <flux:input
            wire:model.live.debounce.300ms="search"
            icon="magnifying-glass"
            placeholder="{{ __('arkhe-watcher::watcher.search') }}"
            class="max-w-md"
        />
        <flux:select wire:model.live="level" class="w-48" placeholder="{{ __('arkhe-watcher::watcher.logs.all_levels') }}">
            <flux:select.option value="">{{ __('arkhe-watcher::watcher.logs.all_levels') }}</flux:select.option>
            @foreach($levels as $lvl)
                <flux:select.option value="{{ $lvl }}">{{ ucfirst($lvl) }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <flux:table :paginate="$entries">
        <flux:table.columns>
            <flux:table.column>{{ __('arkhe-watcher::watcher.columns.time') }}</flux:table.column>
            <flux:table.column>{{ __('arkhe-watcher::watcher.field.level') }}</flux:table.column>
            <flux:table.column>{{ __('arkhe-watcher::watcher.field.message') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse($entries as $entry)
                @php($level = (string) $entry->data('level'))
                <flux:table.row :key="$entry->uuid" class="cursor-pointer" wire:click="showDetail('{{ $entry->uuid }}')">
                    <flux:table.cell class="whitespace-nowrap text-zinc-500">{{ $entry->created_at?->diffForHumans() }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:badge size="sm" :color="in_array($level, ['emergency','alert','critical','error']) ? 'red' : (in_array($level, ['warning','notice']) ? 'amber' : 'zinc')">{{ $level }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell variant="strong" class="max-w-xl truncate">{{ $entry->data('message') }}</flux:table.cell>
                </flux:table.row>
            @empty
                <flux:table.row>
                    <flux:table.cell colspan="3" align="center" class="!py-10 text-zinc-500">
                        {{ __('arkhe-watcher::watcher.empty') }}
                    </flux:table.cell>
                </flux:table.row>
            @endforelse
        </flux:table.rows>
    </flux:table>

    @include('arkhe-watcher::partials.detail')
</div>
