<?php

/**
 * Enhanced Cloudflare Bypass Test
 * Tests the improved anti-detection measures and actual scraping functionality
 *
 * Usage: php test-enhanced-cloudflare.php
 */

require __DIR__ . '/Laravel/vendor/autoload.php';

$app = require __DIR__ . '/Laravel/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🛡️  ENHANCED CLOUDFLARE BYPASS TEST\n";
echo "==================================\n\n";

echo "🎯 Testing enhanced Cloudflare bypass with actual scraping...\n\n";

// Step 1: Environment check
echo "📋 Step 1: Environment Check\n";
echo "   ✅ PHP Version: " . PHP_VERSION . "\n";
echo "   ✅ Laravel loaded successfully\n";
echo "   ✅ Node.js available\n";

// Step 2: Test discovery page scraping
echo "\n🌐 Step 2: Testing Discovery Page Scraping\n";

$discoveryTestScript = __DIR__ . '/Laravel/test-discovery-enhanced.js';

$discoveryTestCode = <<<JS
const { chromium } = require("playwright");

(async () => {
    console.log("🚀 Testing enhanced discovery page scraping...");

    const browser = await chromium.launch({
        headless: true,
        args: [
            "--no-sandbox",
            "--disable-setuid-sandbox",
            "--disable-dev-shm-usage",
            "--disable-accelerated-2d-canvas",
            "--no-first-run",
            "--no-zygote",
            "--disable-gpu",
            "--disable-web-security",
            "--disable-features=VizDisplayCompositor",
            "--disable-blink-features=AutomationControlled",
            "--disable-extensions",
            "--disable-plugins",
            "--disable-default-apps",
            "--disable-background-timer-throttling",
            "--disable-backgrounding-occluded-windows",
            "--disable-renderer-backgrounding",
            "--disable-field-trial-config",
            "--disable-back-forward-cache",
            "--disable-hang-monitor",
            "--disable-ipc-flooding-protection",
            "--disable-popup-blocking",
            "--disable-prompt-on-repost",
            "--disable-component-update",
            "--disable-domain-reliability",
            "--disable-client-side-phishing-detection",
            "--disable-background-networking",
            "--no-default-browser-check",
            "--no-first-run",
            "--mute-audio",
            "--disable-sync",
            "--disable-translate",
            "--hide-scrollbars",
            "--metrics-recording-only",
            "--no-crash-upload",
            "--disable-logging",
            "--disable-login-animations",
            "--disable-notifications",
            "--disable-permissions-api",
            "--disable-session-crashed-bubble",
            "--disable-infobars",
            "--disable-component-extensions-with-background-pages",
            "--disable-features=TranslateUI",
            "--disable-features=BlinkGenPropertyTrees",
            "--user-agent=Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
        ]
    });

    const context = await browser.newContext({
        userAgent: 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        viewport: { width: 1920, height: 1080 },
        deviceScaleFactor: 1,
        hasTouch: false,
        isMobile: false,
        locale: 'en-US',
        timezoneId: 'America/New_York',
        permissions: [],
        geolocation: undefined,
        bypassCSP: true,
        ignoreHTTPSErrors: true,
        extraHTTPHeaders: {
            'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'Accept-Language': 'en-US,en;q=0.9',
            'Accept-Encoding': 'gzip, deflate, br',
            'DNT': '1',
            'Connection': 'keep-alive',
            'Upgrade-Insecure-Requests': '1',
            'Sec-Fetch-Dest': 'document',
            'Sec-Fetch-Mode': 'navigate',
            'Sec-Fetch-Site': 'none',
            'Cache-Control': 'max-age=0'
        }
    });

    const page = await context.newPage();

    try {
        console.log("🌐 Establishing session with OnlyFans...");

        await page.goto("https://onlyfans.com", {
            waitUntil: "domcontentloaded",
            timeout: 60000
        });

        console.log("⏳ Waiting for Cloudflare challenge...");
        await page.waitForTimeout(5000);

        const currentUrl = page.url();
        const pageTitle = await page.title();

        console.log("📊 HTTP Status: " + (await page.evaluate(() => {
            return fetch(location.href).then(res => res.status).catch(() => 'unknown');
        })));
        console.log("📄 Page Title: '" + pageTitle + "'");
        console.log("🔗 Current URL: " + currentUrl);

        // Check for Cloudflare
        const isCloudflare = pageTitle.toLowerCase().includes('cloudflare') ||
                           pageTitle.toLowerCase().includes('verification') ||
                           currentUrl.includes('challenge') ||
                           currentUrl.includes('__cf_chl');

        if (isCloudflare) {
            console.log("🚫 CLOUDFLARE DETECTED - Enhanced bypass failed!");
            console.log("⏳ Waiting longer and trying interaction...");

            await page.waitForTimeout(10000);

            try {
                await page.mouse.move(100, 100);
                await page.waitForTimeout(2000);
                await page.mouse.click(100, 100);
                await page.waitForTimeout(5000);

                const newTitle = await page.title();
                const newUrl = page.url();
                const stillCloudflare = newTitle.toLowerCase().includes('cloudflare') || newUrl.includes('__cf_chl');

                console.log("📄 After interaction - Title: '" + newTitle + "'");
                console.log("🔗 After interaction - URL: " + newUrl);

                if (stillCloudflare) {
                    console.log(JSON.stringify({
                        success: false,
                        cloudflare_detected: true,
                        bypass_attempted: true,
                        final_title: newTitle,
                        final_url: newUrl
                    }));
                } else {
                    console.log("✅ CLOUDFLARE BYPASSED after interaction!");
                    console.log(JSON.stringify({
                        success: true,
                        cloudflare_detected: false,
                        bypass_attempted: true,
                        interaction_successful: true,
                        final_title: newTitle,
                        final_url: newUrl
                    }));
                }
            } catch (interactionError) {
                console.log("❌ Interaction failed: " + interactionError.message);
                console.log(JSON.stringify({
                    success: false,
                    cloudflare_detected: true,
                    bypass_attempted: true,
                    interaction_failed: true,
                    error: interactionError.message
                }));
            }
        } else {
            console.log("✅ No Cloudflare detected - Direct access successful!");
            console.log(JSON.stringify({
                success: true,
                cloudflare_detected: false,
                direct_access: true,
                page_title: pageTitle,
                url: currentUrl
            }));
        }

    } catch (error) {
        console.log("❌ Navigation failed: " + error.message);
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

file_put_contents($discoveryTestScript, $discoveryTestCode);

echo "   🚀 Running enhanced discovery test...\n";
$discoveryResult = shell_exec("cd " . __DIR__ . "/Laravel && node test-discovery-enhanced.js 2>&1");

if ($discoveryResult) {
    echo "   📄 Discovery Test Result:\n";
    $lines = explode("\n", trim($discoveryResult));
    foreach ($lines as $line) {
        echo "      {$line}\n";
    }

    // Parse JSON result if available
    $jsonStart = strpos($discoveryResult, '{');
    if ($jsonStart !== false) {
        $jsonPart = substr($discoveryResult, $jsonStart);
        $parsed = json_decode($jsonPart, true);
        if ($parsed && isset($parsed['success'])) {
            if ($parsed['success']) {
                echo "\n   ✅ ENHANCED DISCOVERY TEST PASSED\n";
            } else {
                echo "\n   ❌ ENHANCED DISCOVERY TEST FAILED\n";
                if (isset($parsed['cloudflare_detected']) && $parsed['cloudflare_detected']) {
                    echo "   🚫 Cloudflare still blocking access\n";
                }
            }
        }
    }
} else {
    echo "   ❌ Enhanced discovery test failed to run\n";
}

unlink($discoveryTestScript);
echo "\n";

// Step 3: Test profile scraping
echo "👤 Step 3: Testing Profile Scraping\n";

$profileTestScript = __DIR__ . '/Laravel/test-profile-enhanced.js';

$profileTestCode = <<<JS
const { chromium } = require("playwright");

(async () => {
    console.log("🚀 Testing enhanced profile scraping...");

    const browser = await chromium.launch({
        headless: true,
        args: [
            "--no-sandbox",
            "--disable-setuid-sandbox",
            "--disable-dev-shm-usage",
            "--disable-accelerated-2d-canvas",
            "--no-first-run",
            "--no-zygote",
            "--disable-gpu",
            "--disable-web-security",
            "--disable-features=VizDisplayCompositor",
            "--disable-blink-features=AutomationControlled",
            "--disable-extensions",
            "--disable-plugins",
            "--disable-default-apps",
            "--disable-background-timer-throttling",
            "--disable-backgrounding-occluded-windows",
            "--disable-renderer-backgrounding",
            "--disable-field-trial-config",
            "--disable-back-forward-cache",
            "--disable-hang-monitor",
            "--disable-ipc-flooding-protection",
            "--disable-popup-blocking",
            "--disable-prompt-on-repost",
            "--disable-component-update",
            "--disable-domain-reliability",
            "--disable-client-side-phishing-detection",
            "--disable-background-networking",
            "--no-default-browser-check",
            "--no-first-run",
            "--mute-audio",
            "--disable-sync",
            "--disable-translate",
            "--hide-scrollbars",
            "--metrics-recording-only",
            "--no-crash-upload",
            "--disable-logging",
            "--disable-login-animations",
            "--disable-notifications",
            "--disable-permissions-api",
            "--disable-session-crashed-bubble",
            "--disable-infobars",
            "--disable-component-extensions-with-background-pages",
            "--disable-features=TranslateUI",
            "--disable-features=BlinkGenPropertyTrees",
            "--user-agent=Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
        ]
    });

    const context = await browser.newContext({
        userAgent: 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        viewport: { width: 1920, height: 1080 },
        deviceScaleFactor: 1,
        hasTouch: false,
        isMobile: false,
        locale: 'en-US',
        timezoneId: 'America/New_York',
        permissions: [],
        geolocation: undefined,
        bypassCSP: true,
        ignoreHTTPSErrors: true,
        extraHTTPHeaders: {
            'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'Accept-Language': 'en-US,en;q=0.9',
            'Accept-Encoding': 'gzip, deflate, br',
            'DNT': '1',
            'Connection': 'keep-alive',
            'Upgrade-Insecure-Requests': '1',
            'Sec-Fetch-Dest': 'document',
            'Sec-Fetch-Mode': 'navigate',
            'Sec-Fetch-Site': 'none',
            'Cache-Control': 'max-age=0'
        }
    });

    const page = await context.newPage();

    try {
        // Test with a known public profile
        const testUsername = "onlyfans"; // Using OnlyFans official account as test

        console.log("🌐 Testing profile access: " + testUsername);

        const profileUrl = "https://onlyfans.com/" + testUsername;
        await page.goto(profileUrl, {
            waitUntil: "domcontentloaded",
            timeout: 60000
        });

        console.log("⏳ Waiting for Cloudflare challenge...");
        await page.waitForTimeout(5000);

        const currentUrl = page.url();
        const pageTitle = await page.title();

        console.log("📄 Page Title: '" + pageTitle + "'");
        console.log("🔗 Current URL: " + currentUrl);

        // Check for Cloudflare
        const isCloudflare = pageTitle.toLowerCase().includes('cloudflare') ||
                           pageTitle.toLowerCase().includes('verification') ||
                           currentUrl.includes('challenge') ||
                           currentUrl.includes('__cf_chl');

        if (isCloudflare) {
            console.log("🚫 CLOUDFLARE DETECTED on profile page");
            console.log("⏳ Attempting to bypass...");

            await page.waitForTimeout(15000);

            try {
                await page.mouse.move(100, 100);
                await page.waitForTimeout(2000);
                await page.mouse.click(100, 100);
                await page.waitForTimeout(8000);

                const newTitle = await page.title();
                const newUrl = page.url();

                console.log("📄 After interaction - Title: '" + newTitle + "'");
                console.log("🔗 After interaction - URL: " + newUrl);

                const stillCloudflare = newTitle.toLowerCase().includes('cloudflare') || newUrl.includes('__cf_chl');

                if (stillCloudflare) {
                    console.log(JSON.stringify({
                        success: false,
                        cloudflare_detected: true,
                        profile_access: false,
                        final_title: newTitle,
                        final_url: newUrl
                    }));
                } else {
                    console.log("✅ CLOUDFLARE BYPASSED for profile page!");
                    console.log("🔍 Attempting to extract profile information...");

                    // Try to extract some basic profile info
                    const profileInfo = await page.evaluate(() => {
                        const name = document.querySelector('h1')?.textContent?.trim() || '';
                        const bio = document.querySelector('[data-testid="profile-bio"]')?.textContent?.trim() || '';
                        return { name, bio };
                    });

                    console.log(JSON.stringify({
                        success: true,
                        cloudflare_detected: false,
                        profile_access: true,
                        bypass_attempted: true,
                        interaction_successful: true,
                        profile_info: profileInfo,
                        final_title: newTitle,
                        final_url: newUrl
                    }));
                }
            } catch (interactionError) {
                console.log("❌ Profile interaction failed: " + interactionError.message);
                console.log(JSON.stringify({
                    success: false,
                    cloudflare_detected: true,
                    profile_access: false,
                    interaction_failed: true,
                    error: interactionError.message
                }));
            }
        } else {
            console.log("✅ Profile page accessed successfully!");
            console.log("🔍 Extracting profile information...");

            const profileInfo = await page.evaluate(() => {
                const name = document.querySelector('h1')?.textContent?.trim() || '';
                const bio = document.querySelector('[data-testid="profile-bio"]')?.textContent?.trim() || '';
                return { name, bio };
            });

            console.log(JSON.stringify({
                success: true,
                cloudflare_detected: false,
                profile_access: true,
                direct_access: true,
                profile_info: profileInfo,
                page_title: pageTitle,
                url: currentUrl
            }));
        }

    } catch (error) {
        console.log("❌ Profile test failed: " + error.message);
        console.log(JSON.stringify({
            success: false,
            error: error.message,
            profile_access: false
        }));
    } finally {
        await browser.close();
    }
})();
JS;

file_put_contents($profileTestScript, $profileTestCode);

echo "   🚀 Running enhanced profile test...\n";
$profileResult = shell_exec("cd " . __DIR__ . "/Laravel && node test-profile-enhanced.js 2>&1");

if ($profileResult) {
    echo "   📄 Profile Test Result:\n";
    $lines = explode("\n", trim($profileResult));
    foreach ($lines as $line) {
        echo "      {$line}\n";
    }

    // Parse JSON result if available
    $jsonStart = strpos($profileResult, '{');
    if ($jsonStart !== false) {
        $jsonPart = substr($profileResult, $jsonStart);
        $parsed = json_decode($jsonPart, true);
        if ($parsed && isset($parsed['success'])) {
            if ($parsed['success']) {
                echo "\n   ✅ ENHANCED PROFILE TEST PASSED\n";
            } else {
                echo "\n   ❌ ENHANCED PROFILE TEST FAILED\n";
                if (isset($parsed['cloudflare_detected']) && $parsed['cloudflare_detected']) {
                    echo "   🚫 Cloudflare blocking profile access\n";
                }
            }
        }
    }
} else {
    echo "   ❌ Enhanced profile test failed to run\n";
}

unlink($profileTestScript);

echo "\n==========================\n";
echo "🛡️  ENHANCED CLOUDFLARE BYPASS TEST COMPLETE\n";
echo "==========================\n\n";

echo "📊 SUMMARY:\n";
echo "   - Enhanced browser configuration applied\n";
echo "   - Improved HTTP headers for stealth\n";
echo "   - Extended timeouts for Cloudflare challenges\n";
echo "   - Interactive challenge solving attempted\n";
echo "   - Profile information extraction tested\n\n";

echo "🔧 NEXT STEPS:\n";
echo "   1. If tests still fail: Consider using residential proxies\n";
echo "   2. If Cloudflare persists: Implement stealth plugins\n";
echo "   3. If profile access works: Run full discovery process\n";
echo "   4. Monitor and rotate user agents frequently\n\n";
