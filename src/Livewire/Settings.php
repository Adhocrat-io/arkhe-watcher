<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\Settings as SettingsStore;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Settings page for the Watcher, branched into Arkhè Main's shared "Réglages"
 * section. Edits the runtime overrides (master switch, per-collector toggles,
 * retention, sampling, live-refresh) persisted by {@see SettingsStore}.
 */
class Settings extends Component
{
    public bool $enabled = true;

    /** @var array<string, bool> keyed by EntryType value */
    public array $watchers = [];

    public int $retention_days = 7;

    public float $sampling = 1.0;

    public string $poll_interval = '';

    public function mount(): void
    {
        $this->enabled = (bool) config('watcher.enabled', true);
        $this->retention_days = (int) config('watcher.retention_days', 7);
        $this->sampling = (float) config('watcher.sampling', 1.0);
        $this->poll_interval = (string) (config('watcher.poll_interval') ?? '');

        $configured = (array) config('watcher.watchers', []);
        foreach ($this->watcherTypes() as $type) {
            $this->watchers[$type->value] = (bool) ($configured[$type->value] ?? true);
        }
    }

    /**
     * Collector entry types only (excludes derived ones like Issue).
     *
     * @return array<int, EntryType>
     */
    protected function watcherTypes(): array
    {
        return array_values(array_filter(
            EntryType::cases(),
            static fn (EntryType $type): bool => $type->isWatcher(),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'enabled'        => ['boolean'],
            'watchers.*'     => ['boolean'],
            'retention_days' => ['integer', 'min:0', 'max:3650'],
            'sampling'       => ['numeric', 'min:0', 'max:1'],
            'poll_interval'  => ['nullable', 'string', 'max:10'],
        ];
    }

    public function save(): void
    {
        $this->validate();

        SettingsStore::save([
            'enabled'        => $this->enabled,
            'watchers'       => array_map(static fn ($v): bool => (bool) $v, $this->watchers),
            'retention_days' => $this->retention_days,
            'sampling'       => $this->sampling,
            'poll_interval'  => $this->poll_interval !== '' ? $this->poll_interval : null,
        ]);

        session()->flash('watcher-settings-saved', __('arkhe-watcher::watcher.settings.saved'));
    }

    public function render(): View
    {
        return view('arkhe-watcher::livewire.settings', [
            'types' => $this->watcherTypes(),
        ])->layout((string) config('arkhe.admin.layout', config('arkhe.layout', 'arkhe::layouts.app')));
    }
}
