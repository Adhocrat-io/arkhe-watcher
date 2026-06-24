<div class="flex h-full w-full flex-1 flex-col gap-6" @if($this->pollInterval()) wire:poll.{{ $this->pollInterval() }} @endif>

    @include('arkhe-watcher::partials.header', ['title' => __('arkhe-watcher::watcher.overview.title')])

    @php($cards = [
        ['label' => __('arkhe-watcher::watcher.overview.requests'),     'value' => $stats['requests'],     'href' => route('arkhe.watcher.requests'),                   'tone' => 'text-zinc-900 dark:text-zinc-100'],
        ['label' => __('arkhe-watcher::watcher.overview.slow_requests'),'value' => $stats['slow'],         'href' => route('arkhe.watcher.requests', ['slow' => 1]),    'tone' => $stats['slow'] ? 'text-amber-600 dark:text-amber-400' : 'text-zinc-900 dark:text-zinc-100'],
        ['label' => __('arkhe-watcher::watcher.overview.avg_response'), 'value' => $stats['avg_ms'].' ms', 'href' => route('arkhe.watcher.requests'),                   'tone' => 'text-zinc-900 dark:text-zinc-100'],
        ['label' => __('arkhe-watcher::watcher.overview.exceptions'),   'value' => $stats['exceptions'],   'href' => route('arkhe.watcher.exceptions'),                 'tone' => $stats['exceptions'] ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100'],
        ['label' => __('arkhe-watcher::watcher.overview.slow_queries'), 'value' => $stats['slow_queries'], 'href' => route('arkhe.watcher.queries'),                    'tone' => $stats['slow_queries'] ? 'text-amber-600 dark:text-amber-400' : 'text-zinc-900 dark:text-zinc-100'],
        ['label' => __('arkhe-watcher::watcher.overview.failed_jobs'),  'value' => $stats['failed_jobs'],  'href' => route('arkhe.watcher.jobs'),                       'tone' => $stats['failed_jobs'] ? 'text-red-600 dark:text-red-400' : 'text-zinc-900 dark:text-zinc-100'],
        ['label' => __('arkhe-watcher::watcher.overview.logs'),         'value' => $stats['logs'],         'href' => route('arkhe.watcher.logs'),                       'tone' => 'text-zinc-900 dark:text-zinc-100'],
        ['label' => __('arkhe-watcher::watcher.overview.mail'),         'value' => $stats['mail'],         'href' => route('arkhe.watcher.mail'),                       'tone' => 'text-zinc-900 dark:text-zinc-100'],
    ])

    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        @foreach($cards as $card)
            <a href="{{ $card['href'] }}" wire:navigate
               class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm transition hover:border-zinc-300 dark:border-zinc-800 dark:bg-zinc-950 dark:hover:border-zinc-700">
                <div class="text-sm text-zinc-500">{{ $card['label'] }}</div>
                <div class="mt-2 text-3xl font-semibold {{ $card['tone'] }}">{{ $card['value'] }}</div>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Recent exceptions --}}
        <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
            <div class="mb-4 flex items-center justify-between">
                <flux:heading size="lg">{{ __('arkhe-watcher::watcher.overview.recent_exceptions') }}</flux:heading>
                <flux:button size="sm" variant="ghost" :href="route('arkhe.watcher.exceptions')" icon-trailing="arrow-right" wire:navigate>
                    {{ __('arkhe-watcher::watcher.exceptions.title') }}
                </flux:button>
            </div>

            @forelse($recentExceptions as $entry)
                <div class="flex items-start justify-between gap-3 border-t border-zinc-100 py-2 first:border-t-0 dark:border-zinc-800">
                    <div class="min-w-0">
                        <div class="truncate font-mono text-xs font-medium">{{ class_basename($entry->data('class')) }}</div>
                        <div class="truncate text-sm text-zinc-500">{{ $entry->data('message') }}</div>
                    </div>
                    <div class="whitespace-nowrap text-xs text-zinc-400">{{ $entry->created_at?->diffForHumans() }}</div>
                </div>
            @empty
                <flux:text class="text-zinc-500">{{ __('arkhe-watcher::watcher.overview.none') }}</flux:text>
            @endforelse
        </div>

        {{-- Slowest requests --}}
        <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-950">
            <div class="mb-4 flex items-center justify-between">
                <flux:heading size="lg">{{ __('arkhe-watcher::watcher.overview.slowest_requests') }}</flux:heading>
                <flux:button size="sm" variant="ghost" :href="route('arkhe.watcher.requests')" icon-trailing="arrow-right" wire:navigate>
                    {{ __('arkhe-watcher::watcher.requests.title') }}
                </flux:button>
            </div>

            @forelse($slowestRequests as $entry)
                <div class="flex items-center justify-between gap-3 border-t border-zinc-100 py-2 first:border-t-0 dark:border-zinc-800">
                    <div class="flex min-w-0 items-center gap-2">
                        <flux:badge size="sm" color="zinc">{{ $entry->data('method') }}</flux:badge>
                        <span class="truncate font-mono text-xs">{{ $entry->data('uri') }}</span>
                    </div>
                    <div class="whitespace-nowrap font-mono text-sm {{ $entry->data('slow') ? 'text-amber-600 dark:text-amber-400' : 'text-zinc-500' }}">
                        {{ $entry->data('duration') }} ms
                    </div>
                </div>
            @empty
                <flux:text class="text-zinc-500">{{ __('arkhe-watcher::watcher.overview.none') }}</flux:text>
            @endforelse
        </div>
    </div>
</div>
