<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire\Concerns;

use Livewire\Attributes\Url;

/**
 * A time-range selector shared by every dashboard page. The selected window is
 * reflected in the URL so links and refreshes preserve it.
 */
trait HasPeriodFilter
{
    #[Url(as: 'period', history: true)]
    public string $period = '24h';

    /**
     * Available time ranges → number of minutes (null = all time).
     *
     * @return array<string, int|null>
     */
    public function periods(): array
    {
        return [
            '1h'  => 60,
            '24h' => 1440,
            '7d'  => 10080,
            '30d' => 43200,
            'all' => null,
        ];
    }

    protected function periodMinutes(): ?int
    {
        return $this->periods()[$this->period] ?? null;
    }

    public function pollInterval(): ?string
    {
        $interval = config('watcher.poll_interval');

        return is_string($interval) && $interval !== '' ? $interval : null;
    }

    public function layout(): string
    {
        return (string) config('arkhe.admin.layout', config('arkhe.layout', 'arkhe::layouts.app'));
    }
}
