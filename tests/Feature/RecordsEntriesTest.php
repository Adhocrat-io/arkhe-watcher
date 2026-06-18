<?php

declare(strict_types=1);

use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

it('buffers entries and writes them on store under one batch', function (): void {
    Watch::record(IncomingEntry::make(EntryType::Log, ['message' => 'first']));
    Watch::record(IncomingEntry::make(EntryType::Log, ['message' => 'second']));

    expect(WatcherEntry::count())->toBe(0); // buffered, not yet written

    Watch::store();

    // Both logs land, and everything flushed in this lifecycle shares one batch
    // (query entries recorded by the QueryWatcher belong to the same batch).
    $logs = WatcherEntry::ofType(EntryType::Log)->get();
    expect($logs)->toHaveCount(2)
        ->and(WatcherEntry::query()->distinct()->count('batch_id'))->toBe(1);
});

it('records executed database queries', function (): void {
    DB::table('users')->where('id', 1)->get();

    Watch::store();

    expect(WatcherEntry::ofType(EntryType::Query)->where('content->sql', 'like', '%users%')->exists())
        ->toBeTrue();
});

it('records reported exceptions with a grouping fingerprint', function (): void {
    Log::error('boom', ['exception' => new RuntimeException('kaboom')]);

    Watch::store();

    $entry = WatcherEntry::ofType(EntryType::Exception)->first();

    expect($entry)->not->toBeNull()
        ->and($entry->data('class'))->toBe(RuntimeException::class)
        ->and($entry->family_hash)->not->toBeNull();
});

it('records logs but not the ones carrying an exception', function (): void {
    Log::warning('plain log');
    Log::error('with exception', ['exception' => new RuntimeException('x')]);

    Watch::store();

    expect(WatcherEntry::ofType(EntryType::Log)->count())->toBe(1)
        ->and(WatcherEntry::ofType(EntryType::Exception)->count())->toBe(1);
});
