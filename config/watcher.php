<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Master switch
    |--------------------------------------------------------------------------
    |
    | When false, every watcher is inert: no listeners are registered and no
    | entries are recorded. The dashboard pages still render (they just show
    | whatever history is already stored). Toggle per-environment with
    | WATCHER_ENABLED.
    |
    */
    'enabled' => env('WATCHER_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Backend mount-point
    |--------------------------------------------------------------------------
    |
    | The Watcher dashboard is branched onto Arkhè Main's admin area. By
    | default it lives at `{arkhe.admin.prefix}/watcher` (e.g.
    | `/administration/watcher`) behind Arkhè's backend middleware plus the
    | `arkhe.watcher` gate. Override the path segment via WATCHER_PATH.
    |
    */
    'path' => env('WATCHER_PATH', 'watcher'),

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    |
    | Stack applied to every dashboard route. `arkhe.backend` is Arkhè Main's
    | backend-access gate; `arkhe.watcher` (registered by this package) lets
    | through any user holding the `permission` below OR an Arkhè root.
    |
    */
    'middleware' => ['web', 'auth', 'arkhe.backend', 'arkhe.watcher'],

    /*
    |--------------------------------------------------------------------------
    | Access permission
    |--------------------------------------------------------------------------
    |
    | Permission checked by the `arkhe.watcher` middleware. Arkhè roots always
    | pass. Grant this permission to any custom role that should reach the
    | monitoring dashboard. The install command can seed it for you.
    |
    */
    'permission' => env('WATCHER_PERMISSION', 'view-watcher'),

    /*
    |--------------------------------------------------------------------------
    | Watchers
    |--------------------------------------------------------------------------
    |
    | Toggle individual collectors. Each maps to a class in
    | Arkhe\Watcher\Watchers. Disable the noisy ones (cache, query) in
    | high-traffic production if storage becomes a concern, or rely on
    | `sampling` below.
    |
    */
    'watchers' => [
        'request'   => env('WATCHER_REQUESTS', true),
        'exception' => env('WATCHER_EXCEPTIONS', true),
        'query'     => env('WATCHER_QUERIES', true),
        'job'       => env('WATCHER_JOBS', true),
        'command'   => env('WATCHER_COMMANDS', true),
        'schedule'  => env('WATCHER_SCHEDULE', true),
        'log'       => env('WATCHER_LOGS', true),
        'mail'      => env('WATCHER_MAIL', true),
        'cache'     => env('WATCHER_CACHE', false),
        'http'      => env('WATCHER_HTTP', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Sampling
    |--------------------------------------------------------------------------
    |
    | Probability (0.0–1.0) that a given lifecycle (HTTP request, job, command)
    | is recorded. 1.0 records everything. Lower it on busy apps to keep the
    | table small while still catching a representative slice. CLI lifecycles
    | (jobs/commands/schedule) are always recorded regardless of this value.
    |
    */
    'sampling' => (float) env('WATCHER_SAMPLING', 1.0),

    /*
    |--------------------------------------------------------------------------
    | Slow thresholds (milliseconds)
    |--------------------------------------------------------------------------
    |
    | Entries slower than these are flagged `slow` and surfaced on the
    | dashboard. `query` also drives N+1 hints on the request detail page.
    |
    */
    'slow' => [
        'request' => (int) env('WATCHER_SLOW_REQUEST', 1000),
        'query'   => (int) env('WATCHER_SLOW_QUERY', 100),
        'job'     => (int) env('WATCHER_SLOW_JOB', 5000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Query-health detectors (laraowl + cardinal style)
    |--------------------------------------------------------------------------
    |
    | Run over each lifecycle's queries to surface `issue` entries:
    | - `n_plus_one`  flags a query fingerprint executed `threshold`+ times in a
    |                 single request (the classic N+1).
    | - `missing_index` flags a slow query filtering on an unindexed column
    |                 (best-effort, via schema introspection).
    |
    */
    'detectors' => [
        'n_plus_one' => [
            'enabled'   => env('WATCHER_DETECT_NPLUSONE', true),
            'threshold' => (int) env('WATCHER_NPLUSONE_THRESHOLD', 5),

            /*
             * Fingerprints / SQL normalisés à ignorer même au-dessus du
             * threshold. Glob `Str::is` (wildcards `*`). Couvre par défaut
             * l'infra Laravel (cache database driver, sessions, jobs) et les
             * caches Spatie Permission (permissions, roles, model_has_*) :
             * ces N+1 sont du bruit, pas des bugs applicatifs.
             */
            'ignore_patterns' => [
                '*from `cache`*',
                '*into `cache`*',
                '*from `cache_locks`*',
                '*into `cache_locks`*',
                '*from `sessions`*',
                '*into `sessions`*',
                '*from `jobs`*',
                '*into `jobs`*',
                '*from `job_batches`*',
                '*from `permissions`*',
                '*from `roles`*',
                '*from `model_has_permissions`*',
                '*from `model_has_roles`*',
                '*from `role_has_permissions`*',
            ],
        ],
        'missing_index' => [
            'enabled' => env('WATCHER_DETECT_MISSING_INDEX', true),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | AI analysis (cardinal-style fix suggestions)
    |--------------------------------------------------------------------------
    |
    | Opt-in. When enabled with an API key, the Issues page and
    | `arkhe:watcher:analyze <uuid>` ask Claude for a root-cause diagnosis and a
    | concrete fix (e.g. a ready-to-run migration for a missing index, or the
    | eager-loading change for an N+1). Calls the Anthropic Messages API via
    | Laravel's HTTP client — no extra package dependency. Defaults to the latest
    | Claude model; override `model` to trade cost for capability.
    |
    */
    'ai' => [
        'enabled'    => env('WATCHER_AI_ENABLED', false),
        'api_key'    => env('WATCHER_AI_API_KEY', env('ANTHROPIC_API_KEY')),
        'model'      => env('WATCHER_AI_MODEL', 'claude-opus-4-8'),
        'max_tokens' => (int) env('WATCHER_AI_MAX_TOKENS', 2000),
        'timeout'    => (int) env('WATCHER_AI_TIMEOUT', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Ignored request paths
    |--------------------------------------------------------------------------
    |
    | Request URIs matching any of these patterns (str_is / wildcards) are not
    | recorded by the request watcher. The Watcher dashboard, Livewire updates
    | and common asset/health endpoints are excluded by default so the tool
    | does not monitor itself.
    |
    */
    'ignore_paths' => [
        'livewire/*',
        'flux/*',
        '*/watcher',
        '*/watcher/*',
        'telescope*',
        'horizon*',
        '_debugbar*',
        'up',
        'favicon.ico',
        'robots.txt',
    ],

    /*
    |--------------------------------------------------------------------------
    | Ignored commands
    |--------------------------------------------------------------------------
    |
    | Artisan commands not recorded by the command watcher (they would create
    | noise, every minute, forever).
    |
    */
    'ignore_commands' => [
        'schedule:run',
        'schedule:finish',
        'horizon:work',
        'horizon:supervisor',
        'queue:work',
        'queue:listen',
        'arkhe:watcher:prune',
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention & pruning
    |--------------------------------------------------------------------------
    |
    | `retention_days` rows older than this are deleted by the
    | `arkhe:watcher:prune` command, scheduled daily when `prune.enabled` is
    | true. Set a per-type override to keep exceptions longer than requests.
    |
    */
    'retention_days' => (int) env('WATCHER_RETENTION_DAYS', 7),

    'retention_overrides' => [
        // 'exception' => 30,
    ],

    'prune' => [
        'enabled'  => env('WATCHER_PRUNE_ENABLED', true),
        'schedule' => env('WATCHER_PRUNE_SCHEDULE', '0 2 * * *'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Live updates
    |--------------------------------------------------------------------------
    |
    | The dashboard pages poll on this interval (Livewire wire:poll) so new
    | entries appear without a refresh. Set to null to disable polling.
    | (Telescope-style polling; no WebSocket server required, unlike laraowl.)
    |
    */
    'poll_interval' => env('WATCHER_POLL_INTERVAL', '10s'),

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */
    'per_page' => (int) env('WATCHER_PER_PAGE', 25),

    /*
    |--------------------------------------------------------------------------
    | Database connection
    |--------------------------------------------------------------------------
    |
    | Connection the `watcher_entries` table lives on. Null = default. Point
    | this at a separate connection to keep monitoring writes off your primary
    | database.
    |
    */
    'connection' => env('WATCHER_DB_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Livewire components
    |--------------------------------------------------------------------------
    |
    | Class map for the dashboard pages, registered under the
    | `arkhe-watcher.<alias>` namespace. Override an entry with your own
    | subclass to customise a page while keeping this package's routing.
    |
    */
    'components' => [
        'overview'   => \Arkhe\Watcher\Livewire\Overview::class,
        'requests'   => \Arkhe\Watcher\Livewire\Requests::class,
        'exceptions' => \Arkhe\Watcher\Livewire\Exceptions::class,
        'queries'    => \Arkhe\Watcher\Livewire\Queries::class,
        'jobs'       => \Arkhe\Watcher\Livewire\Jobs::class,
        'commands'   => \Arkhe\Watcher\Livewire\Commands::class,
        'schedule'   => \Arkhe\Watcher\Livewire\Schedule::class,
        'logs'       => \Arkhe\Watcher\Livewire\Logs::class,
        'mail'       => \Arkhe\Watcher\Livewire\Mail::class,
        'issues'     => \Arkhe\Watcher\Livewire\Issues::class,
        'settings'   => \Arkhe\Watcher\Livewire\Settings::class,
        'entry'      => \Arkhe\Watcher\Livewire\EntryDetail::class,
    ],

];
