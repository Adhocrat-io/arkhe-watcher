<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;

class JobWatcher extends Watcher
{
    /** @var array<string, float> Start timestamps keyed by job id. */
    private array $started = [];

    public function type(): EntryType
    {
        return EntryType::Job;
    }

    public function register(Application $app): void
    {
        $app['events']->listen(JobProcessing::class, function (JobProcessing $event): void {
            $this->started[$this->key($event->job)] = microtime(true);
        });

        $app['events']->listen(JobProcessed::class, function (JobProcessed $event): void {
            $this->record($event->job, $event->connectionName, 'processed');
        });

        $app['events']->listen(JobFailed::class, function (JobFailed $event): void {
            $this->record($event->job, $event->connectionName, 'failed', $event->exception?->getMessage());
        });
    }

    private function record(Job $job, string $connection, string $status, ?string $error = null): void
    {
        $key = $this->key($job);
        $duration = isset($this->started[$key])
            ? round((microtime(true) - $this->started[$key]) * 1000, 2)
            : null;
        unset($this->started[$key]);

        Watch::record(IncomingEntry::make(EntryType::Job, [
            'name'       => $job->resolveName(),
            'connection' => $connection,
            'queue'      => $job->getQueue(),
            'status'     => $status,
            'attempts'   => $job->attempts(),
            'duration'   => $duration,
            'slow'       => $duration !== null && $duration >= (int) config('watcher.slow.job', 5000),
            'error'      => $error !== null ? $this->trim($error, 2000) : null,
        ]));
    }

    private function key(Job $job): string
    {
        return $job->uuid() ?? $job->getJobId() ?? spl_object_hash($job);
    }
}
