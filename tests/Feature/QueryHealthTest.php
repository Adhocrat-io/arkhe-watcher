<?php

declare(strict_types=1);

use Arkhe\Watcher\Livewire\Issues;
use Arkhe\Watcher\Models\WatcherEntry;
use Arkhe\Watcher\Support\EntryType;
use Arkhe\Watcher\Support\IncomingEntry;
use Arkhe\Watcher\Support\IssueDetector;
use Arkhe\Watcher\Support\SqlFingerprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;

/**
 * @param  array<string, mixed>  $extra
 */
function queryEntry(string $sql, bool $slow = false, array $extra = []): IncomingEntry
{
    return IncomingEntry::make(EntryType::Query, array_merge([
        'sql'         => $sql,
        'normalized'  => SqlFingerprint::normalize($sql),
        'fingerprint' => SqlFingerprint::hash($sql),
        'connection'  => '',
        'time'        => $slow ? 500.0 : 2.0,
        'slow'        => $slow,
    ], $extra));
}

it('detects an N+1 pattern and flags the queries', function (): void {
    config()->set('watcher.detectors.n_plus_one.threshold', 5);

    $sql = 'select * from "posts" where "user_id" = ?';
    $entries = [];
    for ($i = 0; $i < 5; $i++) {
        $entries[] = queryEntry($sql);
    }

    $issues = (new IssueDetector)($entries);

    $nPlusOne = array_values(array_filter($issues, fn ($i) => $i->content['kind'] === 'n_plus_one'));

    expect($nPlusOne)->toHaveCount(1)
        ->and($nPlusOne[0]->content['count'])->toBe(5)
        ->and($entries[0]->content['n_plus_one'])->toBeTrue();
});

it('does not flag N+1 below the threshold', function (): void {
    config()->set('watcher.detectors.n_plus_one.threshold', 5);

    $entries = [queryEntry('select * from "posts" where "user_id" = ?')];

    expect((new IssueDetector)($entries))->toBe([]);
});

it('detects a missing index on a slow query against an unindexed column', function (): void {
    $issues = (new IssueDetector)([
        queryEntry('select * from "users" where "name" = ?', slow: true),
    ]);

    $missing = array_values(array_filter($issues, fn ($i) => $i->content['kind'] === 'missing_index'));

    expect($missing)->toHaveCount(1)
        ->and($missing[0]->content['table'])->toBe('users')
        ->and($missing[0]->content['column'])->toBe('name');
});

it('does not flag a missing index when the column is indexed', function (): void {
    $issues = (new IssueDetector)([
        queryEntry('select * from "users" where "email" = ?', slow: true),
    ]);

    expect(array_filter($issues, fn ($i) => $i->content['kind'] === 'missing_index'))->toBe([]);
});

it('renders the Issues dashboard page', function (): void {
    WatcherEntry::create([
        'uuid'        => (string) Str::uuid(),
        'batch_id'    => (string) Str::uuid(),
        'type'        => 'issue',
        'family_hash' => sha1('n_plus_one|abc'),
        'content'     => ['kind' => 'n_plus_one', 'fingerprint' => 'abc', 'sql' => 'select * from posts where user_id = ?', 'count' => 7],
        'created_at'  => now(),
    ]);

    Livewire::test(Issues::class)
        ->assertOk()
        ->assertSee('N+1');
});

it('reports issues from the CLI', function (): void {
    WatcherEntry::create([
        'uuid'        => (string) Str::uuid(),
        'batch_id'    => (string) Str::uuid(),
        'type'        => 'issue',
        'family_hash' => sha1('missing_index|users.name'),
        'content'     => ['kind' => 'missing_index', 'table' => 'users', 'column' => 'name'],
        'created_at'  => now(),
    ]);

    $this->artisan('arkhe:watcher:issues')->assertSuccessful();
});

it('runs AI analysis via the Anthropic API when enabled', function (): void {
    config()->set('watcher.ai.enabled', true);
    config()->set('watcher.ai.api_key', 'test-key');

    Http::fake([
        'api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'text', 'text' => 'Add an index on users.name.']],
        ], 200),
    ]);

    $entry = WatcherEntry::create([
        'uuid'        => (string) Str::uuid(),
        'batch_id'    => (string) Str::uuid(),
        'type'        => 'issue',
        'family_hash' => sha1('missing_index|users.name'),
        'content'     => ['kind' => 'missing_index', 'table' => 'users', 'column' => 'name', 'sql' => 'select * from users where name = ?'],
        'created_at'  => now(),
    ]);

    $this->artisan('arkhe:watcher:analyze', ['uuid' => $entry->uuid])->assertSuccessful();

    Http::assertSent(fn ($request) => $request->url() === 'https://api.anthropic.com/v1/messages'
        && $request['model'] === 'claude-opus-4-8');
});

it('fails AI analysis cleanly when disabled', function (): void {
    config()->set('watcher.ai.enabled', false);

    $entry = WatcherEntry::create([
        'uuid'        => (string) Str::uuid(),
        'batch_id'    => (string) Str::uuid(),
        'type'        => 'issue',
        'family_hash' => null,
        'content'     => ['kind' => 'n_plus_one'],
        'created_at'  => now(),
    ]);

    $this->artisan('arkhe:watcher:analyze', ['uuid' => $entry->uuid])->assertFailed();
});
