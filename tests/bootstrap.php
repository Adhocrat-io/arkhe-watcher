<?php

declare(strict_types=1);

/*
 * Test bootstrap.
 *
 * Prefers this package's own vendor/ (after `composer install`). As a
 * monorepo convenience, falls back to the sibling arkhe-main package's vendor/
 * — which already ships the full test stack (Pest, Testbench, Livewire, Flux,
 * spatie/laravel-permission) — so the suite can run without installing twice.
 */

$local = __DIR__.'/../vendor/autoload.php';
$shared = __DIR__.'/../../main/vendor/autoload.php';

$autoload = is_file($local) ? $local : $shared;

if (! is_file($autoload)) {
    fwrite(STDERR, "No autoloader found. Run `composer install`.\n");
    exit(1);
}

/** @var \Composer\Autoload\ClassLoader $loader */
$loader = require $autoload;

// Ensure this package's classes resolve even when running against the shared
// vendor (where arkhe-watcher is not a registered dependency).
$loader->addPsr4('Arkhe\\Watcher\\', realpath(__DIR__.'/../src').DIRECTORY_SEPARATOR);
$loader->addPsr4('Arkhe\\Watcher\\Tests\\', realpath(__DIR__).DIRECTORY_SEPARATOR);

return $loader;
