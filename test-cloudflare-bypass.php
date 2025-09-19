<?php

/**
 * Cloudflare Bypass Test Script
 * Validates that we can successfully bypass Cloudflare and access OnlyFans
 *
 * Usage: php test-cloudflare-bypass.php
 */

require __DIR__ . '/Laravel/vendor/autoload.php';

$app = require __DIR__ . '/Laravel/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🛡️  CLOUDFLARE BYPASS TEST\n";
echo "==========================\n\n";

echo "🎯 Testing Cloudflare bypass and OnlyFans access...\n\n";

// Step 1: Check environment setup
echo "📋 Step 1: Checking environment setup\n";
echo "   ✅ PHP Version: " . PHP_VERSION . "\n";
echo "   ✅ Laravel loaded successfully\n";

// Check if Playwright is available
echo "   🔍 Checking Playwright availability...\n";
$playwrightCheck = shell_exec('node -e "console.log(\'Node.js working\')" 2>&1');
if (strpos($playwrightCheck, 'Node.js working') !== false) {
    echo "   ✅ Node.js is available\n";
} else {
    echo "   ❌ Node.js not working: {$playwrightCheck}\n";
    exit(1);
}

echo "\n";

// Step 2: Test basic OnlyFans access without authentication
echo "🌐 Step 2: Testing basic OnlyFans access\n";
$basicTestScript = __DIR__ . '/Laravel/test-basic-access.js';

$basicTestCode = <<<JS
const { chromium } = require("playwright");

(async () => {
    console.log("🚀 Testing basic OnlyFans access...");

    const browser = await chromium.launch({
        headless: true,
        args: [
            "--no-sandbox",
            "--disable-setuid-sandbox",
            "--disable-dev-shm-usage",
            "--no-first-run",
            "--no-zygote",
            "--disable-gpu"
        ]
    });

    const context = await browser.newContext();
    const page = await context.newPage();

    try {
        console.log("📡 Navigating to OnlyFans homepage...");

        const response = await page.goto("https://onlyfans.com", {
            waitUntil: "domcontentloaded",
            timeout: 30000
        });

        const statusCode = response.status();
        console.log("📊 HTTP Status: " + statusCode);

        const pageTitle = await page.title();
        console.log("📄 Page Title: '" + pageTitle + "'");

        const currentUrl = page.url();
        console.log("🔗 Current URL: " + currentUrl);

        // Check for Cloudflare indicators
        const content = await page.content();
        const isCloudflare = content.includes('cloudflare') || content.includes('challenge') ||
                           content.includes('blocked') || content.includes('verification') ||
                           pageTitle.toLowerCase().includes('cloudflare');

        if (isCloudflare) {
            console.log("❌ CLOUDFLARE DETECTED - Bypass failed!");
            console.log(JSON.stringify({
                success: false,
                cloudflare_detected: true,
                status_code: statusCode,
                page_title: pageTitle,
                url: currentUrl
            }));
        } else {
            console.log("✅ No Cloudflare detected - Basic access successful!");
            console.log(JSON.stringify({
                success: true,
                cloudflare_detected: false,
                status_code: statusCode,
                page_title: pageTitle,
                url: currentUrl
            }));
        }

    } catch (error) {
        console.log("❌ Navigation failed:", error.message);
        console.log(JSON.stringify({
            success: false,
            error: error.message,
            cloudflare_detected: null
        }));
    } finally {
        await browser.close();
    }
})();
JS;

file_put_contents($basicTestScript, $basicTestCode);

echo "   🚀 Running basic access test...\n";
$basicResult = shell_exec("cd " . __DIR__ . "/Laravel && node test-basic-access.js 2>&1");

if ($basicResult) {
    echo "   📄 Test Result:\n";
    $lines = explode("\n", trim($basicResult));
    foreach ($lines as $line) {
        echo "      {$line}\n";
    }

    // Parse JSON result if available
    $jsonStart = strpos($basicResult, '{');
    if ($jsonStart !== false) {
        $jsonPart = substr($basicResult, $jsonStart);
        $parsed = json_decode($jsonPart, true);
        if ($parsed && isset($parsed['success'])) {
            if ($parsed['success']) {
                echo "\n   ✅ BASIC ACCESS TEST PASSED\n";
            } else {
                echo "\n   ❌ BASIC ACCESS TEST FAILED\n";
                if ($parsed['cloudflare_detected']) {
                    echo "   🚫 Cloudflare is blocking access\n";
                }
            }
        }
    }
} else {
    echo "   ❌ Basic access test failed to run\n";
}

unlink($basicTestScript);
echo "\n";

// Step 3: Test with session cookie if available
echo "🍪 Step 3: Testing with session authentication\n";
$sessionCookie = env('ONLYFANS_SESSION_COOKIE');

if ($sessionCookie) {
    echo "   ✅ Session cookie found\n";
    echo "   🔐 Cookie preview: " . substr($sessionCookie, 0, 20) . "...\n";

    $authTestScript = __DIR__ . '/Laravel/test-auth-access.js';

    $authTestCode = <<<JS
const { chromium } = require("playwright");

(async () => {
    console.log("🚀 Testing OnlyFans access with authentication...");

    const browser = await chromium.launch({
        headless: true,
        args: [
            "--no-sandbox",
            "--disable-setuid-sandbox",
            "--disable-dev-shm-usage",
            "--no-first-run",
            "--no-zygote",
            "--disable-gpu"
        ]
    });

    const context = await browser.newContext();
    const page = await context.newPage();

    try {
        // Add session cookie
        await page.context().addCookies([{
            name: 'session',
            value: process.env.ONLYFANS_SESSION_COOKIE,
            domain: 'onlyfans.com',
            path: '/',
            httpOnly: true,
            secure: true
        }]);

        console.log("📡 Navigating to OnlyFans with authentication...");

        const response = await page.goto("https://onlyfans.com", {
            waitUntil: "domcontentloaded",
            timeout: 30000
        });

        const statusCode = response.status();
        console.log(\`📊 HTTP Status: \${statusCode}\`);

        const pageTitle = await page.title();
        console.log(\`📄 Page Title: "\${pageTitle}"\`);

        // Check for authentication indicators
        const content = await page.content();
        const isLoggedIn = content.includes('logout') || content.includes('sign out') ||
                          content.includes('my account') || content.includes('dashboard');

        const requiresAuth = content.includes('login') || content.includes('sign in');

        console.log("🔐 Authentication status: " + (isLoggedIn ? 'LOGGED IN' : 'NOT LOGGED IN'));
        console.log("🔒 Page requires auth: " + (requiresAuth ? 'YES' : 'NO'));

        // Check for Cloudflare
        const isCloudflare = content.includes('cloudflare') || content.includes('challenge') ||
                           content.includes('blocked') || content.includes('verification') ||
                           pageTitle.toLowerCase().includes('cloudflare');

        if (isCloudflare) {
            console.log("❌ CLOUDFLARE DETECTED - Bypass failed even with auth!");
            console.log(JSON.stringify({
                success: false,
                cloudflare_detected: true,
                authenticated: isLoggedIn,
                requires_auth: requiresAuth,
                status_code: statusCode,
                page_title: pageTitle
            }));
        } else if (isLoggedIn) {
            console.log("✅ AUTHENTICATED ACCESS SUCCESSFUL!");
            console.log(JSON.stringify({
                success: true,
                cloudflare_detected: false,
                authenticated: true,
                requires_auth: false,
                status_code: statusCode,
                page_title: pageTitle
            }));
        } else {
            console.log("⚠️  ACCESS SUCCESSFUL but NOT AUTHENTICATED");
            console.log("💡 Session cookie may be expired or invalid");
            console.log(JSON.stringify({
                success: false,
                cloudflare_detected: false,
                authenticated: false,
                requires_auth: requiresAuth,
                status_code: statusCode,
                page_title: pageTitle
            }));
        }

    } catch (error) {
        console.log("❌ Authenticated access failed:", error.message);
        console.log(JSON.stringify({
            success: false,
            error: error.message,
            authenticated: false,
            cloudflare_detected: null
        }));
    } finally {
        await browser.close();
    }
})();
JS;

    file_put_contents($authTestScript, $authTestCode);

    echo "   🚀 Running authenticated access test...\n";
    $authCommand = "cd " . __DIR__ . "/Laravel && ONLYFANS_SESSION_COOKIE=\"{$sessionCookie}\" node test-auth-access.js";
    $authResult = shell_exec($authCommand . " 2>&1");

    if ($authResult) {
        echo "   📄 Auth Test Result:\n";
        $lines = explode("\n", trim($authResult));
        foreach ($lines as $line) {
            echo "      {$line}\n";
        }
    } else {
        echo "   ❌ Authenticated access test failed to run\n";
    }

    unlink($authTestScript);
} else {
    echo "   ⚠️  No session cookie found in environment\n";
    echo "   💡 Set ONLYFANS_SESSION_COOKIE environment variable for authenticated access\n";
}

echo "\n==========================\n";
echo "🛡️  CLOUDFLARE BYPASS TEST COMPLETE\n";
echo "==========================\n\n";

echo "🔧 Next steps:\n";
echo "   1. If basic access failed: Check your internet connection and proxy settings\n";
echo "   2. If Cloudflare detected: Try different proxy or update browser fingerprinting\n";
echo "   3. If authentication failed: Update your session cookie\n";
echo "   4. If all tests pass: Run the main scraper with confidence\n\n";
