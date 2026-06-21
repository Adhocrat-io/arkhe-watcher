<?php

declare(strict_types=1);

namespace Arkhe\Watcher\Support;

/**
 * Normalises a SQL statement into a stable template — string and numeric
 * literals replaced with `?`, IN-lists collapsed, whitespace squeezed — so that
 * the same query with different bound values shares one fingerprint. This is
 * what makes N+1 detection (repeated fingerprints in a request) and slow-query
 * grouping possible, the way wilfridterry/cardinal does it. Only the normalised
 * template is stored/hashed; the actual literal values never leave via the
 * fingerprint.
 */
final class SqlFingerprint
{
    /**
     * Collapse a SQL string to its literal-free template.
     */
    public static function normalize(string $sql): string
    {
        // Single-quoted string literals → ? (double quotes are left alone: in
        // PostgreSQL/SQLite they wrap identifiers, not string values).
        $sql = (string) preg_replace("/'(?:[^'\\\\]|\\\\.)*'/", '?', $sql);

        // Numeric literals → ?
        $sql = (string) preg_replace('/\b\d+(\.\d+)?\b/', '?', $sql);

        // Squeeze whitespace.
        $sql = trim((string) preg_replace('/\s+/', ' ', $sql));

        // Collapse `in (?, ?, ?)` → `in (?)`.
        $sql = (string) preg_replace('/\b(in)\s*\(\s*\?(?:\s*,\s*\?)*\s*\)/i', '$1 (?)', $sql);

        return $sql;
    }

    /**
     * A stable hash of the normalised query, case-insensitive on keywords.
     */
    public static function hash(string $sql): string
    {
        return sha1(mb_strtolower(self::normalize($sql)));
    }
}
