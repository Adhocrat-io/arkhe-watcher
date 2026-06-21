<?php

declare(strict_types=1);

use Arkhe\Watcher\Support\SqlFingerprint;

it('replaces string and numeric literals with placeholders', function (): void {
    $sql = "select * from \"users\" where \"age\" = 42 and \"name\" = 'bob'";

    expect(SqlFingerprint::normalize($sql))
        ->toBe('select * from "users" where "age" = ? and "name" = ?');
});

it('collapses IN lists to a single placeholder', function (): void {
    $sql = 'select * from "t" where "id" in (1, 2, 3, 4)';

    expect(SqlFingerprint::normalize($sql))
        ->toBe('select * from "t" where "id" in (?)');
});

it('gives the same fingerprint to the same query with different values', function (): void {
    $a = SqlFingerprint::hash('select * from "users" where "id" = 1');
    $b = SqlFingerprint::hash('select * from "users" where "id" = 9999');
    $c = SqlFingerprint::hash('select * from "posts" where "id" = 1');

    expect($a)->toBe($b)
        ->and($a)->not->toBe($c);
});
