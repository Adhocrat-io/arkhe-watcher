<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Log\Events\MessageLogged;

class LogWatcher extends Watcher
{
    public function type(): EntryType
    {
        return EntryType::Log;
    }

    public function register(Application $app): void
    {
        $app['events']->listen(MessageLogged::class, function (MessageLogged $event): void {
            // Reported exceptions are owned by the ExceptionWatcher.
            if (isset($event->context['exception'])) {
                return;
            }

            $this->record($event);
        });
    }

    private function record(MessageLogged $event): void
    {
        Watch::record(IncomingEntry::make(EntryType::Log, [
            'level'   => $event->level,
            'message' => $this->trim($event->message, 5000),
            'context' => $this->safeContext($event->context),
        ]));
    }

    /**
     * Strip non-serialisable values from the log context before storage.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function safeContext(array $context): array
    {
        return array_map(static function (mixed $value): mixed {
            if (is_scalar($value) || $value === null || is_array($value)) {
                return $value;
            }

            return is_object($value) ? $value::class : gettype($value);
        }, $context);
    }
}
