<?php

declare(strict_types=1);

use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Watch;

it('is recording by default', function (): void {
    expect(Watch::isEnabled())->toBeTrue()
        ->and(Watch::isRecording())->toBeTrue();
});

it('stops recording while paused and resumes after', function (): void {
    Watch::pause();
    expect(Watch::isRecording())->toBeFalse();

    Watch::resume();
    expect(Watch::isRecording())->toBeTrue();
});

it('suspends recording inside withoutRecording and restores state', function (): void {
    $observed = Watch::withoutRecording(function (): bool {
        return Watch::isRecording();
    });

    expect($observed)->toBeFalse()
        ->and(Watch::isRecording())->toBeTrue();
});

it('honours the per-watcher config toggle', function (): void {
    config()->set('watcher.watchers.query', false);

    expect(Watch::watches(EntryType::Query))->toBeFalse()
        ->and(Watch::watches(EntryType::Request))->toBeTrue();
});

it('does not record when the master switch is off', function (): void {
    config()->set('watcher.enabled', false);

    Watch::record(IncomingEntry::make(EntryType::Log, ['message' => 'nope']));

    expect(\Arkhe\Watcher\Models\WatcherEntry::count())->toBe(0);
});
