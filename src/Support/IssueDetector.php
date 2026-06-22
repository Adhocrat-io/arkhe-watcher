<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Support;

use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Derives query-health issues from the buffered query entries of a single
 * lifecycle — reproducing wilfridterry/cardinal's detection in-app:
 *
 *  - **N+1**: the same query fingerprint executed many times within one request
 *    (repeated `select … where id = ?` while iterating a collection).
 *  - **Missing index**: a slow query filtering on a column that has no index.
 *
 * Runs as a {@see Recorder} finalizer (inside the re-entrancy guard, so its own
 * schema introspection isn't recorded). Mutates the offending query entries and
 * returns new `issue` entries to append to the same batch.
 */
final class IssueDetector
{
    /** @var array<string, array<int, string>> Per-table indexed columns, memoised for the process. */
    private static array $indexCache = [];

    /**
     * @param  array<int, IncomingEntry>  $entries
     * @return array<int, IncomingEntry>
     */
    public function __invoke(array $entries): array
    {
        $queries = array_filter(
            $entries,
            static fn (IncomingEntry $e): bool => $e->type === EntryType::Query,
        );

        if ($queries === []) {
            return [];
        }

        return [
            ...$this->detectNPlusOne($queries),
            ...$this->detectMissingIndexes($queries),
        ];
    }

    /**
     * Glob match (Str::is) sur un texte contre une liste de patterns. Retourne
     * true dès le premier match.
     *
     * @param  list<string>  $patterns
     */
    private function matchesAny(string $value, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (\Illuminate\Support\Str::is($pattern, $value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, IncomingEntry>  $queries
     * @return array<int, IncomingEntry>
     */
    private function detectNPlusOne(array $queries): array
    {
        if (! (bool) config('watcher.detectors.n_plus_one.enabled', true)) {
            return [];
        }

        $threshold = (int) config('watcher.detectors.n_plus_one.threshold', 5);

        /** @var list<string> $ignorePatterns */
        $ignorePatterns = (array) config('watcher.detectors.n_plus_one.ignore_patterns', []);

        /** @var array<string, array<int, IncomingEntry>> $groups */
        $groups = [];
        foreach ($queries as $query) {
            $fingerprint = (string) ($query->content['fingerprint'] ?? '');
            if ($fingerprint !== '') {
                $groups[$fingerprint][] = $query;
            }
        }

        $issues = [];

        foreach ($groups as $fingerprint => $group) {
            if (count($group) < $threshold) {
                continue;
            }

            // Skip les fingerprints qui matchent un pattern d'ignore — typiquement
            // l'infra Laravel (cache, sessions, jobs) et les caches Spatie
            // Permission (permissions, roles, model_has_*). Ces "N+1" sont du
            // bruit (comportements normaux du framework), pas de vrais bugs
            // applicatifs.
            $sampleSql = (string) ($group[0]->content['normalized'] ?? $group[0]->content['sql'] ?? $fingerprint);
            if ($this->matchesAny($fingerprint, $ignorePatterns) || $this->matchesAny($sampleSql, $ignorePatterns)) {
                continue;
            }

            $sample = $group[0];
            $total = 0.0;
            foreach ($group as $entry) {
                $entry->content['n_plus_one'] = true;
                $total += (float) ($entry->content['time'] ?? 0);
            }

            $issues[] = IncomingEntry::make(EntryType::Issue, [
                'kind'       => 'n_plus_one',
                'fingerprint' => $fingerprint,
                'sql'        => $sample->content['normalized'] ?? $sample->content['sql'] ?? null,
                'count'      => count($group),
                'time_total' => round($total, 2),
                'connection' => $sample->content['connection'] ?? null,
            ])->withFamilyHash(sha1('n_plus_one|'.$fingerprint));
        }

        return $issues;
    }

    /**
     * @param  array<int, IncomingEntry>  $queries
     * @return array<int, IncomingEntry>
     */
    private function detectMissingIndexes(array $queries): array
    {
        if (! (bool) config('watcher.detectors.missing_index.enabled', true)) {
            return [];
        }

        $issues = [];
        $seen = [];

        foreach ($queries as $query) {
            if (($query->content['slow'] ?? false) !== true) {
                continue;
            }

            $sql = (string) ($query->content['sql'] ?? '');
            $table = $this->extractTable($sql);

            if ($table === null) {
                continue;
            }

            $indexed = $this->indexedColumns((string) ($query->content['connection'] ?? ''), $table);

            if ($indexed === null) {
                continue; // could not introspect — stay quiet rather than guess
            }

            foreach ($this->whereColumns($sql) as $column) {
                if (in_array($column, $indexed, true)) {
                    continue;
                }

                $key = $table.'.'.$column;
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $issues[] = IncomingEntry::make(EntryType::Issue, [
                    'kind'        => 'missing_index',
                    'fingerprint' => $query->content['fingerprint'] ?? null,
                    'sql'         => $query->content['normalized'] ?? $sql,
                    'table'       => $table,
                    'column'      => $column,
                    'time'        => $query->content['time'] ?? null,
                    'connection'  => $query->content['connection'] ?? null,
                ])->withFamilyHash(sha1('missing_index|'.$key));
            }
        }

        return $issues;
    }

    /**
     * Best-effort first-table extraction from a SELECT/UPDATE/DELETE. Identifiers
     * may be wrapped in backticks (MySQL) or double quotes (PG/SQLite).
     */
    private function extractTable(string $sql): ?string
    {
        if (preg_match('/\bfrom\s+["`]?([a-zA-Z0-9_]+)["`]?/i', $sql, $m) === 1) {
            return $m[1];
        }

        if (preg_match('/\b(?:update|into)\s+["`]?([a-zA-Z0-9_]+)["`]?/i', $sql, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    /**
     * Columns used in simple `col = ?` / `col > ?` equality/range predicates.
     *
     * @return array<int, string>
     */
    private function whereColumns(string $sql): array
    {
        if (preg_match_all('/["`]?([a-zA-Z0-9_]+)["`]?\s*(?:=|>|<|>=|<=|like)\s*\?/i', $sql, $m) === false) {
            return [];
        }

        return array_values(array_unique($m[1] ?? []));
    }

    /**
     * Flattened list of every indexed column for a table (any position in any
     * index, plus the primary key). Null when introspection is unavailable.
     *
     * @return array<int, string>|null
     */
    private function indexedColumns(string $connection, string $table): ?array
    {
        $cacheKey = $connection.'::'.$table;

        if (array_key_exists($cacheKey, self::$indexCache)) {
            return self::$indexCache[$cacheKey];
        }

        try {
            $builder = $connection !== '' ? Schema::connection($connection) : Schema::getFacadeRoot();

            if (! $builder->hasTable($table)) {
                return self::$indexCache[$cacheKey] = [];
            }

            $columns = [];
            foreach ($builder->getIndexes($table) as $index) {
                foreach ((array) ($index['columns'] ?? []) as $column) {
                    $columns[] = (string) $column;
                }
            }

            return self::$indexCache[$cacheKey] = array_values(array_unique($columns));
        } catch (Throwable) {
            return null;
        }
    }
}
