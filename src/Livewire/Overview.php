<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Livewire;

use Arkhe\Watcher\Livewire\Concerns\HasPeriodFilter;
use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/**
 * Landing page: headline counts per dimension over the selected window plus
 * the most recent exceptions and the slowest requests — the "is anything on
 * fire?" view.
 */
class Overview extends Component
{
    use HasPeriodFilter;

    public function render(): View
    {
        return Watch::withoutRecording(fn (): View => $this->build());
    }

    private function build(): View
    {
        $minutes = $this->periodMinutes();

        $scoped = function (EntryType $type) use ($minutes): Builder {
            $query = WatcherEntry::query()->ofType($type);

            if ($minutes !== null) {
                $query->withinMinutes($minutes);
            }

            return $query;
        };

        $requests = $scoped(EntryType::Request);

        $stats = [
            'requests'   => (clone $requests)->count(),
            'slow'       => (clone $requests)->where('content->slow', true)->count(),
            'avg_ms'     => round((float) (clone $requests)->avg('content->duration'), 1),
            'exceptions' => $scoped(EntryType::Exception)->count(),
            'queries'    => $scoped(EntryType::Query)->count(),
            'slow_queries' => $scoped(EntryType::Query)->where('content->slow', true)->count(),
            'jobs'       => $scoped(EntryType::Job)->count(),
            'failed_jobs' => $scoped(EntryType::Job)->where('content->status', 'failed')->count(),
            'logs'       => $scoped(EntryType::Log)->count(),
            'mail'       => $scoped(EntryType::Mail)->count(),
        ];

        $recentExceptions = $scoped(EntryType::Exception)
            ->latest('id')
            ->limit(5)
            ->get();

        $slowestRequests = (clone $requests)
            ->orderByDesc('content->duration')
            ->limit(5)
            ->get();

        return view('arkhe-watcher::livewire.overview', [
            'stats'            => $stats,
            'recentExceptions' => $recentExceptions,
            'slowestRequests'  => $slowestRequests,
        ])->layout($this->layout());
    }
}
