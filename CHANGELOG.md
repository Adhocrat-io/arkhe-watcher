# Changelog

All notable changes to `adhocrat-io/arkhe-watcher` are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- **Detail flyout removed in favor of a dedicated detail page**
  (`/administration/watcher/entries/{uuid}`, route name
  `arkhe.watcher.entry.show`). Clicking a row or its eye button on any
  listing now `wire:navigate`s to that page. Rationale: `<flux:modal>`
  is implemented as a Web Component whose internal DOM is preserved
  across Livewire morphs — once a user had opened a detail on entry A,
  clicking entry B in the table updated `selectedUuid` server-side but
  the visible content of the modal stayed on A. A dedicated page sidesteps
  the issue, gives shareable URLs, native scroll for stack traces and
  query profiles, and a back button per entry type. The `Issues` page
  keeps its own flyout for the AI analysis side panel.

### Added

- `Arkhe\Watcher\Livewire\EntryDetail` Livewire component + view, route
  `arkhe.watcher.entry.show`, configured via `watcher.components.entry`.
- `Arkhe\Watcher\Support\EntryMarkdown::forEntry()` extracted so the
  detail page renders the markdown payload at template time (no RPC
  trickery needed).

### Removed

- `resources/views/partials/detail.blade.php` (modal partial — replaced
  by the dedicated page).

### Added

- `RequestWatcher` now timestamps three lifecycle markers on every HTTP
  request (`watcher_start` from the middleware, `watcher_route_matched`
  from `RouteMatched`, `watcher_handled` from `RequestHandled`) and
  exposes them in the entry payload as `timing.{bootstrap_ms,
  handling_ms, post_resp_ms}`. A request flagged "slow" with most of
  the time in `bootstrap` is a cold start; in `handling` it's
  controller/view; in `post_resp` it's a write-heavy terminate.
- Detail flyout for `request` entries: new « Queries » section that
  fetches every `query` entry sharing the same `batch_id`, renders
  each one with duration / slow badge / connection / normalized SQL,
  and includes them in the « Copy as markdown » payload. Gives the
  external IA the SQL profile of the request without leaving the
  flyout.
- Detail modal: `wire:key` anchored on entry uuid so Alpine rebuilds
  its state when the user opens another entry — fixes a bug where the
  « Copy as markdown » button copied the previously viewed entry.

### Fixed

- Detail blade no longer uses the inline `@php(...)` directive (removed
  from Blade in Laravel 10+) — switched to the `@php ... @endphp` block
  syntax so the partial compiles on Laravel 13.

### Added (previous unreleased)

- `LogWatcher` now captures a cleaned stack trace for log levels
  `warning` / `error` / `critical` / `alert` / `emergency`. Frames in
  `Arkhe\Watcher\`, `Illuminate\Log\`, `Illuminate\Events\` and
  `Illuminate\Translation\` are stripped so the first frame in the trace is
  the application call site. The trace lands in `content.trace` and is
  serialized as a `text` code fence by the « Copy as markdown » button
  (`partials/detail.blade.php`) — gives the IA full context on where the
  log fired.
- `Requests` page: new `slow` query param (`#[Url]`) filtering on
  `content->slow = true`. When active, a `flux:callout` explains the filter,
  the slow row badge gets a tooltip with the duration vs threshold reason,
  and the « Slow requests » card on the Overview page links straight to
  `requests?slow=1` instead of the unfiltered list.
- `partials/period.blade.php`: the time-range selector now persists in
  `localStorage` (`arkhe-watcher.period`) so the choice carries across
  page navigations. The URL query string (`?period=`) still wins when
  present, keeping shared links explicit.
- N+1 detector: `detectors.n_plus_one.ignore_patterns` configuration. Glob
  fingerprints (e.g. `*from \`cache\`*`) listed here are skipped even above the
  threshold — defaults include Laravel infrastructure (cache database driver,
  sessions, jobs) and Spatie Permission caches (`permissions`, `roles`,
  `model_has_*`), which produce noise N+1s, not real applicative bugs.
- Detail flyout (`partials/detail.blade.php`): « Copy as markdown »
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
