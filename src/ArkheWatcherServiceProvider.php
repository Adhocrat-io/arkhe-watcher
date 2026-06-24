<?php

declare(strict_types=1);

namespace Arkhe\Watcher;

use Arkhe\Main\Support\ArkheNav;
use Arkhe\Watcher\Commands\AnalyzeCommand;
use Arkhe\Watcher\Commands\ClearCommand;
use Arkhe\Watcher\Commands\InstallCommand;
use Arkhe\Watcher\Commands\IssuesCommand;
use Arkhe\Watcher\Commands\PruneCommand;
use Arkhe\Watcher\Http\Middleware\EnsureUserCanWatch;
use Arkhe\Watcher\Livewire\Commands;
use Arkhe\Watcher\Livewire\Exceptions;
use Arkhe\Watcher\Livewire\Issues;
use Arkhe\Watcher\Livewire\Jobs;
use Arkhe\Watcher\Livewire\Logs;
use Arkhe\Watcher\Livewire\Mail;
use Arkhe\Watcher\Livewire\Overview;
use Arkhe\Watcher\Livewire\Queries;
use Arkhe\Watcher\Livewire\Requests;
use Arkhe\Watcher\Livewire\Schedule;
use Arkhe\Watcher\Livewire\Settings as SettingsPage;
use Arkhe\Watcher\Support\IssueDetector;
use Arkhe\Watcher\Support\Recorder;
use Arkhe\Watcher\Support\Settings;
use Arkhe\Watcher\Watchers\CacheWatcher;
use Arkhe\Watcher\Watchers\CommandWatcher;
use Arkhe\Watcher\Watchers\ExceptionWatcher;
use Arkhe\Watcher\Watchers\HttpClientWatcher;
use Arkhe\Watcher\Watchers\JobWatcher;
use Arkhe\Watcher\Watchers\LogWatcher;
use Arkhe\Watcher\Watchers\MailWatcher;
use Arkhe\Watcher\Watchers\QueryWatcher;
use Arkhe\Watcher\Watchers\RequestWatcher;
use Arkhe\Watcher\Watchers\ScheduleWatcher;
use Arkhe\Watcher\Watchers\Watcher;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Scheduling\Schedule as ConsoleSchedule;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Routing\Router;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class ArkheWatcherServiceProvider extends PackageServiceProvider
{
    /**
     * Watchers registered (in order) when monitoring is enabled. Each honours
     * its own `watcher.watchers.<type>` toggle before subscribing.
     *
     * @var array<int, class-string<Watcher>>
     */
    private const WATCHERS = [
        RequestWatcher::class,
        ExceptionWatcher::class,
        QueryWatcher::class,
        JobWatcher::class,
        CommandWatcher::class,
        ScheduleWatcher::class,
        LogWatcher::class,
        MailWatcher::class,
        CacheWatcher::class,
        HttpClientWatcher::class,
    ];

    /**
     * Default Livewire page map. Each entry is overridable via
     * `config('watcher.components.<alias>')` to point at a host-app subclass.
     *
     * @var array<string, class-string>
     */
    public const COMPONENT_DEFAULTS = [
        'overview'   => Overview::class,
        'requests'   => Requests::class,
        'exceptions' => Exceptions::class,
        'queries'    => Queries::class,
        'jobs'       => Jobs::class,
        'commands'   => Commands::class,
        'schedule'   => Schedule::class,
        'logs'       => Logs::class,
        'mail'       => Mail::class,
        'issues'     => Issues::class,
        'settings'   => SettingsPage::class,
    ];

    public function configurePackage(Package $package): void
    {
        $package
            ->name('arkhe-watcher')
            ->hasConfigFile('watcher')
            ->hasViews('arkhe-watcher')
            ->hasTranslations()
            ->hasRoute('watcher')
            ->hasMigration('create_watcher_entries_table')
            ->hasMigration('create_watcher_settings_table')
            ->hasCommand(InstallCommand::class)
            ->hasCommand(PruneCommand::class)
            ->hasCommand(ClearCommand::class)
            ->hasCommand(IssuesCommand::class)
            ->hasCommand(AnalyzeCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(Recorder::class);
    }

    public function packageBooted(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('arkhe.watcher', EnsureUserCanWatch::class);

        foreach (self::COMPONENT_DEFAULTS as $alias => $default) {
            $class = (string) config("watcher.components.{$alias}", $default);
            Livewire::component("arkhe-watcher.{$alias}", $class);
        }

        // Layer dashboard-edited overrides onto the config BEFORE the watchers
        // read it, so the master switch and per-collector toggles take effect.
        Settings::apply();

        if (Watch::isEnabled()) {
            $this->registerWatchers();
            $this->registerDetectors();
            $this->registerFlushPoints();
        }

        $this->registerNavigation();

        $this->registerPruneSchedule();
    }

    /**
     * Branch the Watcher onto Arkhè Main's shared sidebar via the {@see ArkheNav}
     * registry — its own collapsible "Watcher" group, visible to anyone who can
     * watch. No sidebar patching needed: the host already renders
     * `arkhe::partials.sidebar-items`. Guarded so the package degrades cleanly
     * if paired with a Main older than the registry.
     */
    private function registerNavigation(): void
    {
        if (! class_exists(ArkheNav::class)) {
            return;
        }

        $canWatch = static function (?object $user): bool {
            if ($user === null) {
                return false;
            }

            if (method_exists($user, 'isArkheRoot') && $user->isArkheRoot()) {
                return true;
            }

            return method_exists($user, 'can') && $user->can((string) config('watcher.permission', 'view-watcher'));
        };

        $section = ArkheNav::section(
            'watcher',
            heading: static fn (): string => __('arkhe-watcher::watcher.menu'),
            priority: 90,
            can: $canWatch,
        );

        // Chaque entrée : [menu key, icon, route name, EntryType value de la
        // page détail à matcher pour rester actif quand on est sur
        // `arkhe.watcher.entry.show` avec une entry de ce type].
        $pages = [
            ['overview',   'chart-bar',                  'index',      null],
            ['requests',   'globe-alt',                  'requests',   'request'],
            ['exceptions', 'bug-ant',                    'exceptions', 'exception'],
            ['queries',    'circle-stack',               'queries',    'query'],
            ['issues',     'exclamation-triangle',       'issues',     'issue'],
            ['jobs',       'queue-list',                 'jobs',       'job'],
            ['commands',   'command-line',               'commands',   'command'],
            ['schedule',   'clock',                      'schedule',   'schedule'],
            ['logs',       'document-text',              'logs',       'log'],
            ['mail',       'envelope',                   'mail',       'mail'],
        ];

        foreach ($pages as $i => [$key, $icon, $route, $entryType]) {
            $section->item(
                key: $key,
                label: static fn (): string => __("arkhe-watcher::watcher.{$key}.title"),
                icon: $icon,
                route: "arkhe.watcher.{$route}",
                // L'item reste actif :
                //   - sur sa route propre (la liste)
                //   - sur la page détail `entry.show` SI le type de l'entry
                //     correspond à ce listing (la liste exceptions reste
                //     surlignée quand on consulte le détail d'une exception)
                // Sans ça, le sidebar collapsait dès qu'on cliquait sur une
                // row pour ouvrir le détail dédié.
                active: static function () use ($route, $entryType): bool {
                    if (request()->routeIs("arkhe.watcher.{$route}")) {
                        return true;
                    }
                    if ($entryType === null || ! request()->routeIs('arkhe.watcher.entry.show')) {
                        return false;
                    }
                    $uuid = (string) request()->route('uuid');

                    return $uuid !== '' && \Arkhe\Watcher\Watch::withoutRecording(
                        static fn (): bool => \Arkhe\Watcher\Models\WatcherEntry::query()
                            ->where('uuid', $uuid)
                            ->where('type', $entryType)
                            ->exists()
                    );
                },
                priority: ($i + 1) * 10,
            );
        }

        // The Watcher's *settings* belong in Arkhè's shared "Réglages" section,
        // alongside every other package's settings (the goal: one common menu).
        ArkheNav::section('settings')->item(
            key: 'watcher',
            label: static fn (): string => __('arkhe-watcher::watcher.settings.menu'),
            icon: 'adjustments-horizontal',
            route: 'arkhe.watcher.settings',
            active: 'arkhe.watcher.settings',
            priority: 50,
        );
    }

    /**
     * Register the query-health analyzer as a recorder finalizer, so each
     * lifecycle's queries are scanned for N+1 and missing-index issues just
     * before the batch is written. Only meaningful when the query watcher and at
     * least one detector are on.
     */
    private function registerDetectors(): void
    {
        $nPlusOne = (bool) config('watcher.detectors.n_plus_one.enabled', true);
        $missingIndex = (bool) config('watcher.detectors.missing_index.enabled', true);

        if (! Watch::watches(\Arkhe\Watcher\Support\EntryType::Query) || (! $nPlusOne && ! $missingIndex)) {
            return;
        }

        $this->app->make(Recorder::class)->addFinalizer($this->app->make(IssueDetector::class));
    }

    /**
     * Boot every enabled watcher so it subscribes to its framework events.
     */
    private function registerWatchers(): void
    {
        foreach (self::WATCHERS as $class) {
            /** @var Watcher $watcher */
            $watcher = $this->app->make($class);

            if ($watcher->enabled()) {
                $watcher->register($this->app);
            }
        }
    }

    /**
     * A buffered batch is written to storage at the end of each lifecycle:
     * HTTP terminate, and — for the console — after each job, command finish
     * and scheduled task. Registered after the watchers so their recording
     * listeners run first.
     */
    private function registerFlushPoints(): void
    {
        $this->app->terminating(static fn () => Watch::store());

        $events = $this->app['events'];

        $store = static fn () => Watch::store();

        $events->listen(JobProcessed::class, $store);
        $events->listen(JobFailed::class, $store);
        $events->listen(ScheduledTaskFinished::class, $store);
        $events->listen(ScheduledTaskFailed::class, $store);
        $events->listen(ScheduledTaskSkipped::class, $store);

        // CommandFinished must flush too, but only after the CommandWatcher has
        // recorded the command — hence the priority-less late registration here.
        $events->listen(\Illuminate\Console\Events\CommandFinished::class, $store);
    }

    /**
     * Schedule the daily prune of stale entries (mirrors Arkhè Main's sitemap
     * scheduling pattern). Skipped when `watcher.prune.enabled` is false.
     */
    private function registerPruneSchedule(): void
    {
        if (! (bool) config('watcher.prune.enabled', true)) {
            return;
        }

        $this->callAfterResolving(ConsoleSchedule::class, static function (ConsoleSchedule $schedule): void {
            $schedule->command('arkhe:watcher:prune')
                ->cron((string) config('watcher.prune.schedule', '0 2 * * *'))
                ->name('arkhe-watcher:prune')
                ->onOneServer();
        });
    }
}
