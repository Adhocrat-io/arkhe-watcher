<?php

declare(strict_types=1);

use Arkhe\Watcher\Livewire\Commands;
use Arkhe\Watcher\Livewire\EntryDetail;
use Arkhe\Watcher\Livewire\Exceptions;
use Arkhe\Watcher\Livewire\Issues;
use Arkhe\Watcher\Livewire\Jobs;
use Arkhe\Watcher\Livewire\Logs;
use Arkhe\Watcher\Livewire\Mail;
use Arkhe\Watcher\Livewire\Overview;
use Arkhe\Watcher\Livewire\Queries;
use Arkhe\Watcher\Livewire\Requests;
use Arkhe\Watcher\Livewire\Schedule;
use Arkhe\Watcher\Livewire\Settings;
use Illuminate\Support\Facades\Route;

$middleware = (array) config('watcher.middleware');

// Resolve each Livewire page through the `watcher.components` map so a host app
// can swap in its own subclass without redeclaring routes.
$component = static fn (string $alias, string $default): string => (string) config("watcher.components.{$alias}", $default);

// Nest the dashboard under Arkhè Main's admin prefix, e.g. /administration/watcher.
$prefix = trim((string) config('arkhe.admin.prefix', config('arkhe.route_prefix', 'administration')), '/')
    .'/'.trim((string) config('watcher.path', 'watcher'), '/');

Route::middleware($middleware)
    ->prefix($prefix)
    ->name('arkhe.watcher.')
    ->group(function () use ($component): void {
        Route::get('/',           $component('overview', Overview::class))->name('index');
        Route::get('/requests',   $component('requests', Requests::class))->name('requests');
        Route::get('/exceptions', $component('exceptions', Exceptions::class))->name('exceptions');
        Route::get('/queries',    $component('queries', Queries::class))->name('queries');
        Route::get('/issues',     $component('issues', Issues::class))->name('issues');
        Route::get('/jobs',       $component('jobs', Jobs::class))->name('jobs');
        Route::get('/commands',   $component('commands', Commands::class))->name('commands');
        Route::get('/schedule',   $component('schedule', Schedule::class))->name('schedule');
        Route::get('/logs',       $component('logs', Logs::class))->name('logs');
        Route::get('/mail',       $component('mail', Mail::class))->name('mail');

        // Page détail dédiée : remplace l'ancienne modale Flux qui souffrait
        // d'un bug de re-render (le portail Web Component préservait le
        // contenu de la 1re entry vue, quel que soit le morph Livewire).
        Route::get('/entries/{uuid}', $component('entry', EntryDetail::class))->name('entry.show');

        // Settings change monitoring behaviour — gate behind Arkhè's root area
        // (manage-roles) on top of the dashboard middleware.
        Route::get('/settings', $component('settings', Settings::class))
            ->middleware('arkhe.root')
            ->name('settings');
    });
