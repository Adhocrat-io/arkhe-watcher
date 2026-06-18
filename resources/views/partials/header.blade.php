{{-- Page heading + time-range selector. Expects $title in scope. --}}
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <flux:heading size="xl">{{ $title }}</flux:heading>
        <flux:text class="mt-1 text-zinc-500">{{ __('arkhe-watcher::watcher.subtitle') }}</flux:text>
    </div>

    @include('arkhe-watcher::partials.period')
</div>
