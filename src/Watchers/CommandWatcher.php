<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Contracts\Foundation\Application;

class CommandWatcher extends Watcher
{
    private ?float $startedAt = null;

    public function type(): EntryType
    {
        return EntryType::Command;
    }

    public function register(Application $app): void
    {
        $app['events']->listen(CommandStarting::class, function (CommandStarting $event): void {
            $this->startedAt = microtime(true);
        });

        $app['events']->listen(CommandFinished::class, function (CommandFinished $event): void {
            $this->record($event);
        });
    }

    private function record(CommandFinished $event): void
    {
        $command = $event->command ?? $event->input->getFirstArgument();

        if ($command === null || $this->ignored($command)) {
            $this->startedAt = null;

            return;
        }

        $duration = $this->startedAt !== null
            ? round((microtime(true) - $this->startedAt) * 1000, 2)
            : null;
        $this->startedAt = null;

        Watch::record(IncomingEntry::make(EntryType::Command, [
            'command'   => $command,
            'arguments' => (string) $event->input,
            'exit_code' => $event->exitCode,
            'status'    => $event->exitCode === 0 ? 'ok' : 'error',
            'duration'  => $duration,
        ]));
    }

    private function ignored(string $command): bool
    {
        foreach ((array) config('watcher.ignore_commands', []) as $pattern) {
            if (\Illuminate\Support\Str::is($pattern, $command)) {
                return true;
            }
        }

        return false;
    }
}
