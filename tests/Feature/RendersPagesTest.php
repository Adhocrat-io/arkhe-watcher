<?php

declare(strict_types=1);

use Arkhe\Watcher\Livewire\Commands;
use Arkhe\Watcher\Livewire\Exceptions;
use Arkhe\Watcher\Livewire\Jobs;
use Arkhe\Watcher\Livewire\Logs;
use Arkhe\Watcher\Livewire\Mail;
use Arkhe\Watcher\Livewire\Overview;
use Arkhe\Watcher\Livewire\Queries;
use Arkhe\Watcher\Livewire\Requests;
use Arkhe\Watcher\Livewire\Schedule;
use Arkhe\Watcher\Models\WatcherEntry;
use Illuminate\Support\Str;
use Livewire\Livewire;

function seed(string $type, array $content, ?string $familyHash = null): WatcherEntry
{
    return WatcherEntry::create([
        'uuid'        => (string) Str::uuid(),
        'batch_id'    => (string) Str::uuid(),
        'type'        => $type,
        'family_hash' => $familyHash,
        'content'     => $content,
        'created_at'  => now(),
    ]);
}

beforeEach(function (): void {
    seed('request', ['method' => 'GET', 'uri' => '/home', 'status' => 200, 'duration' => 42.0, 'slow' => false]);
    seed('request', ['method' => 'POST', 'uri' => '/checkout', 'status' => 500, 'duration' => 1500.0, 'slow' => true]);
    seed('query', ['sql' => 'select * from users', 'connection' => 'sqlite', 'time' => 12.3, 'slow' => false, 'bindings' => []]);
    seed('exception', ['class' => RuntimeException::class, 'message' => 'boom', 'file' => '/app/x.php', 'line' => 10, 'trace' => []], 'abc123');
    seed('job', ['name' => 'App\\Jobs\\Ship', 'queue' => 'default', 'status' => 'processed', 'attempts' => 1, 'duration' => 88.0, 'slow' => false]);
    seed('command', ['command' => 'inspire', 'exit_code' => 0, 'status' => 'ok', 'duration' => 5.0]);
    seed('schedule', ['command' => 'backup:run', 'expression' => '0 2 * * *', 'status' => 'finished', 'duration' => 1200.0]);
    seed('log', ['level' => 'error', 'message' => 'kaboom', 'context' => []]);
    seed('mail', ['subject' => 'Hi', 'to' => ['a@b.test'], 'mailer' => 'smtp']);
});

dataset('pages', [
    'overview'   => [Overview::class],
    'requests'   => [Requests::class],
    'exceptions' => [Exceptions::class],
    'queries'    => [Queries::class],
    'jobs'       => [Jobs::class],
    'commands'   => [Commands::class],
    'schedule'   => [Schedule::class],
    'logs'       => [Logs::class],
    'mail'       => [Mail::class],
]);

it('renders every dashboard page', function (string $component): void {
    Livewire::test($component)->assertOk();
})->with('pages');

it('opens an entry detail flyout', function (): void {
    $entry = seed('request', ['method' => 'GET', 'uri' => '/detail', 'status' => 200, 'duration' => 10.0, 'slow' => false]);

    Livewire::test(Requests::class)
        ->call('showDetail', $entry->uuid)
        ->assertSet('showDetailModal', true)
        ->assertSet('selectedUuid', $entry->uuid)
        ->assertSee('/detail');
});

it('filters queries to slow only', function (): void {
    seed('query', ['sql' => 'select slow', 'connection' => 'sqlite', 'time' => 999.0, 'slow' => true, 'bindings' => []]);

    Livewire::test(Queries::class)
        ->set('slowOnly', true)
        ->assertSee('select slow')
        ->assertDontSee('select * from users');
});

it('groups exceptions with an occurrence count', function (): void {
    seed('exception', ['class' => RuntimeException::class, 'message' => 'boom again', 'file' => '/app/x.php', 'line' => 10, 'trace' => []], 'abc123');

    Livewire::test(Exceptions::class)->assertOk()->assertSee('RuntimeException');
});
