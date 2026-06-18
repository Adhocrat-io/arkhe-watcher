{{-- Time-range buttons, bound to the component's $period property. --}}
<flux:button.group>
    @foreach($this->periods() as $key => $minutes)
        <flux:button
            size="sm"
            :variant="$period === $key ? 'primary' : 'filled'"
            wire:click="$set('period', '{{ $key }}')"
        >
            {{ __('arkhe-watcher::watcher.periods.'.$key) }}
        </flux:button>
    @endforeach
</flux:button.group>
