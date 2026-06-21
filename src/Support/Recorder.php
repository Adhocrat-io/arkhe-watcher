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

    /**
     * Callbacks run over the buffered batch just before it is written — they may
     * mutate existing entries or return new ones to append (e.g. the issue
     * analyzer deriving N+1 / missing-index findings from the query entries).
     *
     * @var array<int, callable(array<int, IncomingEntry>): (array<int, IncomingEntry>|null)>
     */
    private array $finalizers = [];

    /**
     * @param  callable(array<int, IncomingEntry>): (array<int, IncomingEntry>|null)  $finalizer
     */
    public function addFinalizer(callable $finalizer): void
    {
        $this->finalizers[] = $finalizer;
    }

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

        // Run analyzers over the batch (N+1, missing-index, …). Guarded by the
        // re-entrancy flag above so any schema introspection they trigger is not
        // itself recorded. Each may append derived `issue` entries.
        foreach ($this->finalizers as $finalizer) {
            try {
                $extra = $finalizer($this->entries);
                if (is_array($extra)) {
                    foreach ($extra as $entry) {
                        $this->entries[] = $entry;
                    }
                }
            } catch (Throwable) {
                // A misbehaving analyzer must never break the flush.
            }
        }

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
