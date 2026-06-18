<div class="flex h-full w-full flex-1 flex-col gap-6" @if($this->pollInterval()) wire:poll.{{ $this->pollInterval() }} @endif>

    @include('arkhe-watcher::partials.header', ['title' => __('arkhe-watcher::watcher.exceptions.title')])

    <flux:input
        wire:model.live.debounce.300ms="search"
        icon="magnifying-glass"
        placeholder="{{ __('arkhe-watcher::watcher.search') }}"
        class="max-w-md"
    />

    <flux:table :paginate="$groups">
        <flux:table.columns>
            <flux:table.column>{{ __('arkhe-watcher::watcher.field.class') }}</flux:table.column>
            <flux:table.column>{{ __('arkhe-watcher::watcher.field.message') }}</flux:table.column>
            <flux:table.column align="center">{{ __('arkhe-watcher::watcher.exceptions.occurrences') }}</flux:table.column>
            <flux:table.column align="end">{{ __('arkhe-watcher::watcher.exceptions.last_seen') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse($groups as $group)
                @php($entry = $entries[$group->last_id] ?? null)
                @continue($entry === null)
                <flux:table.row :key="$group->last_id" class="cursor-pointer" wire:click="showDetail('{{ $entry->uuid }}')">
                    <flux:table.cell variant="strong" class="font-mono text-xs">
                        {{ class_basename($entry->data('class')) }}
                        <div class="text-zinc-400">{{ \Illuminate\Support\Str::after(dirname((string) $entry->data('file')), base_path().DIRECTORY_SEPARATOR) }}:{{ $entry->data('line') }}</div>
                    </flux:table.cell>
                    <flux:table.cell class="max-w-md truncate">{{ $entry->data('message') }}</flux:table.cell>
                    <flux:table.cell align="center">
                        <flux:badge size="sm" color="red">{{ $group->occurrences }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell align="end" class="whitespace-nowrap text-zinc-500">
                        {{ \Illuminate\Support\Carbon::parse($group->last_seen)->diffForHumans() }}
                    </flux:table.cell>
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
