<?php

declare(strict_types=1);

/**
 * Boots the application Larastan analyses against, one process at a time, and registers
 * this package's view namespace in it.
 *
 * One process at a time: PHPStan 2.4 no longer runs `bootstrapFiles` before a parallel
 * analysis starts. It forks its workers first, and every worker runs the files itself, all
 * at the same moment. For a package, Larastan boots Testbench's skeleton application, and
 * the first boot on a fresh checkout - which every CI run is - sets that skeleton up: it
 * links the skeleton's `vendor` to this one and writes `bootstrap/cache/packages.php`, the
 * providers package discovery found. Each step deletes before it writes, so workers doing
 * it together undo each other. One that builds the manifest while another has the link
 * removed finds no packages, writes an empty manifest, and boots without a single
 * discovered provider - Filament's among them, and Filament's are what register
 * `Str::sanitizeHtml()` and `Stringable::sanitizeHtml()`. Only the files that worker
 * analysed then report the macros as undefined, so the job failed on one run and passed on
 * the rerun with the same dependencies. Holding a lock around Larastan's bootstrap lets the
 * first worker set the skeleton up alone and every later one find it done.
 * `phpstan.neon.dist` takes Larastan's file out of `bootstrapFiles` for this, so it is
 * required here instead.
 *
 * The view namespace: `view-string` is not a syntactic check. `ViewStringType::accepts()`
 * asks a live `View\Factory` whether the name exists. In an application that Factory is
 * configured by the time Larastan boots; in a package it is not, because the namespace is
 * registered by this package's own service provider, which nothing here ever runs. Without
 * it, every `view('filament-advanced-rich-editor::…')` in `src` is reported as a string
 * where a view-string was expected - a finding about the analyser's setup rather than about
 * the code. Registering it rather than silencing the errors keeps the check doing its job:
 * a view name with a typo in it is still a name the Factory cannot find.
 */

use Composer\InstalledVersions;
use Illuminate\Support\Facades\View;

// Keyed by this checkout, so two checkouts never wait on each other. A lock that cannot be
// opened leaves the boot unguarded, which is how every run worked before this file did this.
$lock = fopen(sys_get_temp_dir().DIRECTORY_SEPARATOR.'phpstan-bootstrap-'.md5(__DIR__).'.lock', 'c');

if ($lock !== false) {
    flock($lock, LOCK_EX);
}

try {
    require_once InstalledVersions::getInstallPath('larastan/larastan').'/bootstrap.php';
} finally {
    // Larastan's bootstrap exits on a boot it cannot recover from, which skips this - the
    // lock is released with the process then.
    if ($lock !== false) {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

if (! function_exists('view')) {
    return;
}

try {
    View::addNamespace('filament-advanced-rich-editor', __DIR__.'/resources/views');
} catch (Throwable) {
    // No container to configure - the analysis then behaves exactly as it did before this
    // file existed, which is a worse result but not a broken run.
}
