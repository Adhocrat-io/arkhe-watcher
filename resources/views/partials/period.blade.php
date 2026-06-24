{{--
    Time-range buttons, bound to the component's $period property.

    The selected window is persisted across page changes via localStorage so a
    user who picks "7d" on the Overview stays on "7d" when navigating to
    Requests / Exceptions / etc. The URL query string (`?period=`) still
    wins when present so shared links keep their explicit window.

    Implementation:
      - on x-init: if the current URL has no explicit `period=` query and the
        Livewire state is the default (`24h`), read localStorage and push the
        stored value into Livewire (`$wire.set('period', …)`).
      - on click: write the new value to localStorage.
--}}
<div
    x-data="{
        storageKey: 'arkhe-watcher.period',
        init() {
            const params = new URLSearchParams(window.location.search);
            if (params.has('period')) {
                return; // explicit URL wins
            }
            const stored = localStorage.getItem(this.storageKey);
            if (stored && stored !== @js($period)) {
                this.$wire.set('period', stored);
            }
        },
        persist(value) {
            localStorage.setItem(this.storageKey, value);
        }
    }"
>
    <flux:button.group>
        @foreach($this->periods() as $key => $minutes)
            <flux:button
                size="sm"
                :variant="$period === $key ? 'primary' : 'filled'"
                wire:click="$set('period', '{{ $key }}')"
                x-on:click="persist('{{ $key }}')"
            >
                {{ __('arkhe-watcher::watcher.periods.'.$key) }}
            </flux:button>
        @endforeach
    </flux:button.group>
</div>
