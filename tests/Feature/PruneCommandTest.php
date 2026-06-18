<?php

declare(strict_types=1);

use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\EntryType;
use Illuminate\Support\Str;

function seedEntry(string $type, string $createdAt): void
{
    WatcherEntry::insert([
        'uuid'        => (string) Str::uuid(),
        'batch_id'    => (string) Str::uuid(),
        'type'        => $type,
        'family_hash' => null,
        'content'     => json_encode(['x' => 1]),
        'created_at'  => $createdAt,
    ]);
}

it('prunes entries older than the retention window', function (): void {
    config()->set('watcher.retention_days', 7);

    seedEntry('request', now()->subDays(10)->toDateTimeString());
    seedEntry('request', now()->subDay()->toDateTimeString());

    $this->artisan('arkhe:watcher:prune')->assertSuccessful();

    expect(WatcherEntry::ofType(EntryType::Request)->count())->toBe(1);
});

it('honours per-type retention overrides', function (): void {
    config()->set('watcher.retention_days', 1);
    config()->set('watcher.retention_overrides', ['exception' => 30]);

    seedEntry('exception', now()->subDays(10)->toDateTimeString());
    seedEntry('request', now()->subDays(10)->toDateTimeString());

    $this->artisan('arkhe:watcher:prune')->assertSuccessful();

    expect(WatcherEntry::ofType(EntryType::Exception)->count())->toBe(1)
        ->and(WatcherEntry::ofType(EntryType::Request)->count())->toBe(0);
});

it('prunes by an explicit hour override', function (): void {
    seedEntry('log', now()->subHours(5)->toDateTimeString());
    seedEntry('log', now()->subMinutes(30)->toDateTimeString());

    $this->artisan('arkhe:watcher:prune', ['--hours' => 2])->assertSuccessful();

    expect(WatcherEntry::ofType(EntryType::Log)->count())->toBe(1);
});
