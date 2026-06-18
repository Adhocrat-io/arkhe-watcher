<div class="flex h-full w-full flex-1 flex-col gap-6">

    <div>
        <flux:heading size="xl">{{ __('arkhe-watcher::watcher.settings.title') }}</flux:heading>
        <flux:text class="mt-1 text-zinc-500">{{ __('arkhe-watcher::watcher.settings.intro') }}</flux:text>
    </div>

    @if(session('watcher-settings-saved'))
        <flux:callout variant="success" icon="check-circle" :heading="session('watcher-settings-saved')" />
    @endif

    <form wire:submit="save" class="flex flex-col gap-8">

        {{-- Master switch --}}
        <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
            <flux:switch
                wire:model="enabled"
                :label="__('arkhe-watcher::watcher.settings.enabled')"
                :description="__('arkhe-watcher::watcher.settings.enabled_hint')"
            />
        </div>

        {{-- Per-collector toggles --}}
        <div>
            <flux:heading size="lg" class="mb-3">{{ __('arkhe-watcher::watcher.settings.watchers') }}</flux:heading>
            <div class="grid grid-cols-1 gap-3 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-950 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($types as $type)
                    <flux:switch
                        wire:model="watchers.{{ $type->value }}"
                        :label="__('arkhe-watcher::watcher.settings.types.'.$type->value)"
                    />
                @endforeach
            </div>
        </div>

        {{-- Numeric / interval settings --}}
        <div class="grid grid-cols-1 gap-4 rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-950 md:grid-cols-3">
            <flux:field>
                <flux:label>{{ __('arkhe-watcher::watcher.settings.retention_days') }}</flux:label>
                <flux:input type="number" min="0" max="3650" wire:model="retention_days" />
                <flux:description>{{ __('arkhe-watcher::watcher.settings.retention_hint') }}</flux:description>
                <flux:error name="retention_days" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('arkhe-watcher::watcher.settings.sampling') }}</flux:label>
                <flux:input type="number" step="0.05" min="0" max="1" wire:model="sampling" />
                <flux:description>{{ __('arkhe-watcher::watcher.settings.sampling_hint') }}</flux:description>
                <flux:error name="sampling" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('arkhe-watcher::watcher.settings.poll_interval') }}</flux:label>
                <flux:input wire:model="poll_interval" placeholder="10s" />
                <flux:description>{{ __('arkhe-watcher::watcher.settings.poll_hint') }}</flux:description>
                <flux:error name="poll_interval" />
            </flux:field>
        </div>

        <div class="flex items-center gap-3">
            <flux:button type="submit" variant="primary" icon="check">
                {{ __('arkhe-watcher::watcher.settings.save') }}
            </flux:button>
            <flux:text class="text-zinc-500">{{ __('arkhe-watcher::watcher.settings.note_boot') }}</flux:text>
        </div>
    </form>
</div>
