<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Support;

use Arkhe\Watcher\Models\WatcherEntry;
use Illuminate\Support\Str;
use Throwable;

/**
 * Buffers entries produced during a single lifecycle and writes them in one
 * bulk insert at a well-defined flush point (HTTP terminate, job processed,
 * command finished, scheduled task done). Buffering keeps recording off the
 * request's critical path, and the shared `batchId` ties together everything
 * that happened during that lifecycle.
 *
 * Registered as a singleton so every watcher records into the same buffer.
 */
class Recorder
{
    /** @var array<int, IncomingEntry> */
    private array $entries = [];

    private ?string $batchId = null;

    /**
     * Re-entrancy guard. The insert itself fires query events; without this we
     * would record the watcher's own writes and recurse.
     */
    private bool $storing = false;

    public function batchId(): string
    {
        return $this->batchId ??= (string) Str::uuid();
    }

    public function record(IncomingEntry $entry): void
    {
        if ($this->storing) {
            return;
        }

        $this->entries[] = $entry;
    }

    public function isEmpty(): bool
    {
        return $this->entries === [];
    }

    /**
     * Flush the buffer to the database. Failures are swallowed: monitoring must
     * never break the request it is observing.
     */
    public function store(): void
    {
        if ($this->entries === [] || $this->storing) {
            return;
        }

        $this->storing = true;

        $batchId = $this->batchId();
        $now = now()->toDateTimeString();

        $rows = array_map(
            static fn (IncomingEntry $entry): array => $entry->toRow($batchId, $now),
            $this->entries,
        );

        try {
            WatcherEntry::query()->insert($rows);
        } catch (Throwable) {
            // Storage backend unavailable / schema not migrated — drop silently.
        } finally {
            $this->entries = [];
            $this->batchId = null;
            $this->storing = false;
        }
    }
}
