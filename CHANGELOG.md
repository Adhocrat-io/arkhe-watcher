# Changelog

All notable changes to `adhocrat-io/arkhe-watcher` are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- N+1 detector: `detectors.n_plus_one.ignore_patterns` configuration. Glob
  fingerprints (e.g. `*from \`cache\`*`) listed here are skipped even above the
  threshold — defaults include Laravel infrastructure (cache database driver,
  sessions, jobs) and Spatie Permission caches (`permissions`, `roles`,
  `model_has_*`), which produce noise N+1s, not real applicative bugs.
- Detail flyout (`partials/detail.blade.php`): new « Copy as markdown »
  button. Serializes the whole entry (metadata + every content field, with
  stack traces formatted as code fences) to the clipboard via
  `navigator.clipboard` — designed so the user can paste a complete problem
  report into an external AI for analysis / fix suggestions.

### Added (initial release)

- Initial release. In-app monitoring branched onto Arkhè Main, reproducing the
  core of laraowl without a separate application.
- Watchers: requests, exceptions (grouped by fingerprint), database queries
  (slow detection), jobs, artisan commands, scheduled tasks, logs, mail, cache
  (opt-in) and outgoing HTTP client calls.
- Buffered, fail-safe `Recorder` writing one bulk insert per lifecycle, with a
  shared `batch_id`, a master switch, per-watcher toggles and HTTP sampling.
- Flux UI dashboard (`/administration/watcher`): Overview, Requests, Exceptions,
  Queries, Jobs, Commands, Scheduled tasks, Logs and Mail — each with time-range
  filter, search, detail flyout and live polling.
- **Watcher** sidebar menu — a dedicated collapsible group registered onto
  Arkhè Main's shared `ArkheNav` navigation registry (requires Arkhè Main
  ≥ 3.2), gated by the `view-watcher` permission (or Arkhè root). No sidebar
  patching required: the menu appears wherever the host renders
  `arkhe::partials.sidebar-items`.
- Commands: `arkhe:watcher:install`, `arkhe:watcher:prune` (scheduled daily) and
  `arkhe:watcher:clear`.
- **Settings page** (root-only, `arkhe.watcher.settings`) branched into Arkhè
  Main's shared "Réglages" section: master switch, per-collector toggles,
  retention, HTTP sampling and live-refresh interval. Overrides are stored in
  `watcher_settings` and merged over the config defaults at boot.
- **Query health (cardinal-style)** — SQL fingerprinting/normalisation on every
  query; an analyzer that derives **N+1** (repeated fingerprint in a lifecycle)
  and **missing-index** (slow query on an unindexed column) `issue` entries; an
  **Issues** dashboard page (grouped, kind filter); `arkhe:watcher:issues`
  report command; and **opt-in AI fix suggestions** (`arkhe:watcher:analyze` +
  an Issues-page action) that ask Claude (default `claude-opus-4-8`) for a
  diagnosis and a concrete fix, via Laravel's HTTP client.
- French and English translations.
