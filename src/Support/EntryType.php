<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Support;

/**
 * The canonical list of entry `type` values stored in `watcher_entries`.
 * Kept as a backed enum so watchers, repositories and Livewire pages share
 * one source of truth instead of stringly-typed literals scattered around.
 */
enum EntryType: string
{
    case Request = 'request';
    case Exception = 'exception';
    case Query = 'query';
    case Job = 'job';
    case Command = 'command';
    case Schedule = 'schedule';
    case Log = 'log';
    case Mail = 'mail';
    case Cache = 'cache';
    case Http = 'http';
    case Issue = 'issue';

    /**
     * Flux icon name used in the sidebar and page headings for this type.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Request   => 'globe-alt',
            self::Exception => 'bug-ant',
            self::Query     => 'circle-stack',
            self::Job       => 'queue-list',
            self::Command   => 'command-line',
            self::Schedule  => 'clock',
            self::Log       => 'document-text',
            self::Mail      => 'envelope',
            self::Cache     => 'bolt',
            self::Http      => 'arrow-top-right-on-square',
            self::Issue     => 'exclamation-triangle',
        };
    }

    /**
     * Whether this type is produced by a toggleable collector (Issue is
     * derived by the analyzer from query entries, not a collector).
     */
    public function isWatcher(): bool
    {
        return $this !== self::Issue;
    }
}
