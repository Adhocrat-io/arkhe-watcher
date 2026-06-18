<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Watchers;

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Log\Events\MessageLogged;
use Throwable;

/**
 * Records reported exceptions. Laravel's exception handler reports through the
 * logger with the throwable in `context['exception']`, so listening to
 * MessageLogged captures every reported exception without wrapping the handler.
 * The {@see LogWatcher} deliberately skips these same messages to avoid dupes.
 */
class ExceptionWatcher extends Watcher
{
    public function type(): EntryType
    {
        return EntryType::Exception;
    }

    public function register(Application $app): void
    {
        $app['events']->listen(MessageLogged::class, function (MessageLogged $event): void {
            if (! isset($event->context['exception']) || ! $event->context['exception'] instanceof Throwable) {
                return;
            }

            $this->record($event->context['exception']);
        });
    }

    public function record(Throwable $exception): void
    {
        $trace = collect($exception->getTrace())
            ->take(30)
            ->map(static fn (array $frame): array => [
                'file'     => $frame['file'] ?? null,
                'line'     => $frame['line'] ?? null,
                'function' => $frame['function'] ?? null,
                'class'    => $frame['class'] ?? null,
            ])
            ->all();

        Watch::record(
            IncomingEntry::make(EntryType::Exception, [
                'class'   => $exception::class,
                'message' => $this->trim($exception->getMessage(), 2000),
                'code'    => $exception->getCode(),
                'file'    => $exception->getFile(),
                'line'    => $exception->getLine(),
                'trace'   => $trace,
            ])->withFamilyHash($this->fingerprint($exception))
        );
    }

    /**
     * Group recurrences of the same exception (class + first frame) so the
     * index can show one row with an occurrence count.
     */
    private function fingerprint(Throwable $exception): string
    {
        return sha1($exception::class.'|'.$exception->getFile().'|'.$exception->getLine());
    }
}
