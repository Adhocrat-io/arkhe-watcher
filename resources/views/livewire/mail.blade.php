<div class="flex h-full w-full flex-1 flex-col gap-6" @if($this->pollInterval()) wire:poll.{{ $this->pollInterval() }} @endif>

    @include('arkhe-watcher::partials.header', ['title' => __('arkhe-watcher::watcher.mail.title')])

    <flux:input
        wire:model.live.debounce.300ms="search"
        icon="magnifying-glass"
        placeholder="{{ __('arkhe-watcher::watcher.search') }}"
        class="max-w-md"
    />

    <flux:table :paginate="$entries">
        <flux:table.columns>
            <flux:table.column>{{ __('arkhe-watcher::watcher.columns.time') }}</flux:table.column>
            <flux:table.column>{{ __('arkhe-watcher::watcher.field.subject') }}</flux:table.column>
            <flux:table.column>{{ __('arkhe-watcher::watcher.field.to') }}</flux:table.column>
            <flux:table.column>{{ __('arkhe-watcher::watcher.field.mailer') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @forelse($entries as $entry)
                <flux:table.row :key="$entry->uuid" class="cursor-pointer" wire:click="showDetail('{{ $entry->uuid }}')">
                    <flux:table.cell class="whitespace-nowrap text-zinc-500">{{ $entry->created_at?->diffForHumans() }}</flux:table.cell>
                    <flux:table.cell variant="strong">{{ $entry->data('subject') ?: '—' }}</flux:table.cell>
                    <flux:table.cell class="font-mono text-xs text-zinc-500">{{ implode(', ', (array) $entry->data('to', [])) }}</flux:table.cell>
                    <flux:table.cell class="text-zinc-500">{{ $entry->data('mailer') ?: '—' }}</flux:table.cell>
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
