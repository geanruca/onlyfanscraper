<?php

/**
 * Manual validation script for the bin script ./bin/bin/scrape-to-get-profiles --count=10
 *
 * This script validates that the bin script:
 * 1. Executes without fatal errors
 * 2. Properly processes the --count=10 parameter
 * 3. Returns appropriate JSON output structure
 * 4. Handles the scraping workflow correctly (even if scraping fails due to missing dependencies)
 *
 * Note: This validates the script's logic and parameter handling, not actual scraping
 * which requires browser automation, valid cookies, and network access.
 *
 * Usage: php validate-bin-script.php
 */

require __DIR__ . '/Laravel/vendor/autoload.php';

$app = require __DIR__ . '/Laravel/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🔍 VALIDATION: Testing bin script ./bin/bin/scrape-to-get-profiles --count=10\n\n";

// Step 1: Record initial state
$initialCount = App\Models\Profile::count();
echo "📊 Step 1: Initial profile count: {$initialCount}\n";

// Step 2: Test various scenarios
$testCases = [
    [
        'name' => 'Valid count parameter (--count=10)',
        'command' => '--count=10 --json',
        'should_succeed' => true,
        'expected_target' => 10
    ],
    [
        'name' => 'Valid count parameter (--count=5)',
        'command' => '--count=5 --json',
        'should_succeed' => true,
        'expected_target' => 5
    ],
    [
        'name' => 'Help flag',
        'command' => '--help',
        'should_succeed' => true,
        'is_help' => true
    ],
    [
        'name' => 'Invalid count (too high)',
        'command' => '--count=101 --json',
        'should_succeed' => false,
        'expected_error' => 'Count must be between 1 and 100'
    ],
    [
        'name' => 'Invalid count (zero)',
        'command' => '--count=0 --json',
        'should_succeed' => false,
        'expected_error' => 'Count must be between 1 and 100'
    ]
];

$allTestsPassed = true;

foreach ($testCases as $testCase) {
    echo "\n🧪 Testing: {$testCase['name']}\n";

    // Execute the bin script
    $scriptPath = __DIR__ . '/bin/scrape-to-get-profiles';
    $command = "cd " . __DIR__ . " && php {$scriptPath} {$testCase['command']} 2>&1";

    echo "🚀 Running: php bin/scrape-to-get-profiles {$testCase['command']}\n";
    $output = shell_exec($command);

    if ($output === null) {
        echo "❌ FAILED: Script failed to execute or returned no output\n";
        $allTestsPassed = false;
        continue;
    }

    echo "✅ Script executed and produced output\n";

    // Check for fatal errors
    if (strpos($output, 'Fatal error') !== false) {
        echo "❌ FAILED: Script has fatal errors\n";
        echo "📄 Error details: " . substr($output, strpos($output, 'Fatal error'), 200) . "\n";
        $allTestsPassed = false;
        continue;
    }

    // Parse JSON output (if expected)
    if (strpos($testCase['command'], '--json') !== false) {
        $result = json_decode($output, true);

        if ($result === null) {
            // Try to extract JSON from mixed output
            if (preg_match('/\{.*\}/s', $output, $matches)) {
                $result = json_decode($matches[0], true);
            }
        }

        if ($result === null) {
            echo "❌ FAILED: Expected JSON output but got invalid JSON\n";
            echo "📄 Raw output preview: " . substr($output, 0, 200) . "...\n";
            $allTestsPassed = false;
            continue;
        }

        echo "✅ Script returned valid JSON response\n";

        // Validate JSON structure
        if (!isset($result['target_count'])) {
            echo "❌ FAILED: JSON response missing 'target_count' field\n";
            $allTestsPassed = false;
            continue;
        }

        if (isset($testCase['expected_target']) && $result['target_count'] !== $testCase['expected_target']) {
            echo "❌ FAILED: Expected target_count {$testCase['expected_target']}, got {$result['target_count']}\n";
            $allTestsPassed = false;
            continue;
        }

        echo "✅ JSON structure is valid (target_count: {$result['target_count']})\n";

        // Check for expected success/failure
        if (isset($testCase['expected_error'])) {
            if (strpos($output, $testCase['expected_error']) === false) {
                echo "❌ FAILED: Expected error message not found: {$testCase['expected_error']}\n";
                $allTestsPassed = false;
                continue;
            }
            echo "✅ Expected error message found: {$testCase['expected_error']}\n";
        }

    } elseif (isset($testCase['is_help'])) {
        // Validate help output
        if (strpos($output, 'OnlyFans profile discovery') === false) {
            echo "❌ FAILED: Help output missing expected content\n";
            $allTestsPassed = false;
            continue;
        }
        if (strpos($output, 'Usage:') === false) {
            echo "❌ FAILED: Help output missing usage information\n";
            $allTestsPassed = false;
            continue;
        }
        echo "✅ Help output contains expected content\n";
    }

    echo "✅ PASSED: {$testCase['name']}\n";
}

// Step 3: Test script without parameters (should show help)
echo "\n🧪 Testing: No parameters (should show help)\n";
$scriptPath = __DIR__ . '/bin/bin/scrape-to-get-profiles';
$command = "cd " . __DIR__ . " && php {$scriptPath} 2>&1";
$output = shell_exec($command);

if (strpos($output, 'Usage:') !== false) {
    echo "✅ PASSED: Script shows help when no parameters provided\n";
} else {
    echo "❌ FAILED: Script should show help when no parameters provided\n";
    $allTestsPassed = false;
}

// Step 4: Check that database wasn't modified (since scraping requires external dependencies)
echo "\n📊 Step 4: Checking database integrity...\n";
$finalCount = App\Models\Profile::count();

if ($finalCount === $initialCount) {
    echo "✅ PASSED: Database unchanged (as expected, since scraping requires external setup)\n";
} else {
    echo "⚠️  WARNING: Database was modified ({$initialCount} → {$finalCount})\n";
    echo "   This might indicate unexpected behavior or that some scraping succeeded\n";
}

// Final result
echo "\n" . str_repeat("=", 60) . "\n";
if ($allTestsPassed) {
    echo "🎉 VALIDATION PASSED!\n";
    echo "✅ The bin script ./bin/bin/scrape-to-get-profiles --count=10\n";
    echo "   properly handles parameters and executes without errors.\n";
    echo "✅ Script logic, parameter parsing, and error handling work correctly.\n";
    echo "ℹ️  Note: Actual scraping requires browser automation, valid cookies,\n";
    echo "   and network access which aren't available in this test environment.\n";
} else {
    echo "❌ VALIDATION FAILED!\n";
    echo "❌ The bin script has issues with parameter handling or execution.\n";
}
echo str_repeat("=", 60) . "\n";

echo "\n💡 Current database status:\n";
echo "   Total profiles: " . App\Models\Profile::count() . "\n";
echo "   Database integrity: " . ($finalCount === $initialCount ? "✅ Maintained" : "⚠️  Modified") . "\n";

echo "\n🔧 To test actual scraping functionality, you would need:\n";
echo "   - Chrome/Chromium browser installed\n";
echo "   - Playwright browsers installed (npx playwright install)\n";
echo "   - Valid OnlyFans session cookies\n";
echo "   - Network access to onlyfans.com\n";
echo "   - Residential proxies (optional but recommended)\n";
