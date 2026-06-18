<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Contracts\Foundation\Application;

/**
 * Records each scheduled task run (finished / failed / skipped) so the
 * dashboard can verify cron health — a task that stops appearing is a missed
 * schedule. Mirrors laraowl's heartbeat view, in-app.
 */
class ScheduleWatcher extends Watcher
{
    public function type(): EntryType
    {
        return EntryType::Schedule;
    }

    public function register(Application $app): void
    {
        $events = $app['events'];

        $events->listen(ScheduledTaskFinished::class, function (ScheduledTaskFinished $event): void {
            $this->record($event->task, 'finished', $event->runtime);
        });

        $events->listen(ScheduledTaskFailed::class, function (ScheduledTaskFailed $event): void {
            $this->record($event->task, 'failed', null, $event->exception?->getMessage());
        });

        $events->listen(ScheduledTaskSkipped::class, function (ScheduledTaskSkipped $event): void {
            $this->record($event->task, 'skipped');
        });
    }

    private function record(ScheduledEvent $task, string $status, ?float $runtime = null, ?string $error = null): void
    {
        Watch::record(IncomingEntry::make(EntryType::Schedule, [
            'command'     => $task->command ?? $task->description ?? 'Closure',
            'description' => $task->description,
            'expression'  => $task->expression,
            'status'      => $status,
            'duration'    => $runtime !== null ? round($runtime * 1000, 2) : null,
            'output'      => $this->readOutput($task),
            'error'       => $error !== null ? $this->trim($error, 2000) : null,
        ]));
    }

    private function readOutput(ScheduledEvent $task): ?string
    {
        $path = $task->output ?? null;

        // Only readable when the task pipes output to a real file (->sendOutputTo()),
        // not the default null device.
        if (! is_string($path) || $path === '' || in_array($path, ['/dev/null', 'NUL'], true) || ! is_file($path)) {
            return null;
        }

        return $this->trim((string) @file_get_contents($path), 3000);
    }
}
