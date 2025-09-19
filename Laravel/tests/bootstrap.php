<?php

// PHPUnit bootstrap for the project.
// - Loads Composer autoload
// - Provides a compat shim for legacy IDE runner class PHPUnit_TextUI_ResultPrinter

// Ensure errors are visible during tests
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Set a default timezone to avoid PHP warnings
if (!\ini_get('date.timezone')) {
    date_default_timezone_set('UTC');
}

// Load Composer autoload
$autoloadPaths = [
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../vendor/autoload.php',
];
$loaded = false;
foreach ($autoloadPaths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $loaded = true;
        break;
    }
}
if (!$loaded) {
    fwrite(STDERR, "Composer autoload not found. Run 'composer install'.\n");
}

// Backward compatibility for some IDE PHPUnit runners that still reference
// the legacy class name from old PHPUnit versions.
if (!class_exists('PHPUnit_TextUI_ResultPrinter')) {
    if (class_exists(PHPUnit\TextUI\DefaultResultPrinter::class)) {
        class_alias(PHPUnit\TextUI\DefaultResultPrinter::class, 'PHPUnit_TextUI_ResultPrinter');
    } elseif (class_exists(PHPUnit\TextUI\ResultPrinter::class)) {
        class_alias(PHPUnit\TextUI\ResultPrinter::class, 'PHPUnit_TextUI_ResultPrinter');
    } else {
        // Final fallback: define an empty class to satisfy IDE checks.
        // It won't be used by PHPUnit 10/11 itself.
        class PHPUnit_TextUI_ResultPrinter
        {
        }
    }
}
