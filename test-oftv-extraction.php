<?php

/**
 * Test script to debug peyton.kinsly extraction from oftv profile
 */

require __DIR__ . '/Laravel/vendor/autoload.php';

$app = require __DIR__ . '/Laravel/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🧪 OFTV EXTRACTION TEST\n";
echo "======================\n\n";

$testScript = __DIR__ . '/Laravel/test-oftv-debug.js';

$testCode = <<<JS
const { chromium } = require("playwright");

(async () => {
    console.log("🚀 Testing OFTV profile extraction...");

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
        ignoreHTTPSErrors: true
    });

    const page = await context.newPage();

    try {
        console.log("🌐 Navigating to https://onlyfans.com/oftv");

        await page.goto("https://onlyfans.com/oftv", {
            waitUntil: "domcontentloaded",
            timeout: 60000
        });

        console.log("⏳ Waiting for Cloudflare challenge...");
        await page.waitForTimeout(5000);

        const currentUrl = page.url();
        const pageTitle = await page.title();

        const httpStatus = await page.evaluate(() => {
            return fetch(location.href).then(res => res.status).catch(() => 'unknown');
        });
        console.log("📊 HTTP Status: " + httpStatus);
        console.log("📄 Page Title: '" + pageTitle + "'");
        console.log("🔗 Current URL: " + currentUrl);

        // Check for Cloudflare
        const isCloudflare = pageTitle.toLowerCase().includes('cloudflare') ||
                           pageTitle.toLowerCase().includes('verification') ||
                           currentUrl.includes('challenge') ||
                           currentUrl.includes('__cf_chl');

        if (isCloudflare) {
            console.log("🚫 CLOUDFLARE DETECTED!");
            console.log("⏳ Waiting longer...");
            await page.waitForTimeout(15000);

            const newTitle = await page.title();
            const newUrl = page.url();
            console.log("📄 After wait - Title: '" + newTitle + "'");
            console.log("🔗 After wait - URL: " + newUrl);

            if (newTitle.toLowerCase().includes('cloudflare') || newUrl.includes('__cf_chl')) {
                console.log("❌ Cloudflare still blocking access");
                console.log(JSON.stringify({
                    success: false,
                    cloudflare_blocked: true,
                    page_title: newTitle,
                    url: newUrl
                }));
                await browser.close();
                return;
            }
        }

        console.log("✅ Page loaded successfully!");
        await page.waitForTimeout(3000);

        // Comprehensive debugging
        console.log("\n🔍 COMPREHENSIVE DEBUGGING:");

        // 1. Optional debugging for specific usernames during development
        const pageContent = await page.content();
        const debugUsernames = ['peyton.kinsly', 'peyton', 'kinsly'];
        const hasDebugUsernames = debugUsernames.some(name => pageContent.includes(name));
        if (hasDebugUsernames) {
            console.log("1️⃣ Page contains references to debug usernames");
        }

        // 2. Find all links
        const allLinks = await page.$$eval('a[href]', links => links.map(link => ({
            href: link.href,
            text: link.textContent.trim(),
            visible: link.offsetWidth > 0 && link.offsetHeight > 0
        })));

        console.log("2️⃣ Total links found:", allLinks.length);

        // 3. Find peyton-related links
        const peytonLinks = allLinks.filter(link =>
            link.href.includes('peyton') || link.text.includes('peyton')
        );
        console.log("3️⃣ Peyton-related links:", peytonLinks.length);
        peytonLinks.forEach((link, i) => {
            console.log("   " + (i+1) + ". Href: " + link.href);
            console.log("      Text: '" + link.text + "'");
        });

        // 4. Check specific selectors
        const selectorsToCheck = [
            'a[href*="/u/"]',
            'a[href*="/@"]',
            '[data-testid*="suggested"] a[href*="/"]',
            '[data-testid*="followed"] a[href*="/"]',
            '.profile-card a[href*="/"]',
            '.user-card a[href*="/"]'
        ];

        console.log("4️⃣ Selector results:");
        for (const selector of selectorsToCheck) {
            try {
                const elements = await page.$$eval(selector, els => els.map(el => ({
                    href: el.href,
                    text: el.textContent.trim()
                })));
                console.log("   " + selector + ": " + elements.length + " elements");
                if (elements.length > 0 && elements.length <= 10) {
                    elements.forEach((el, i) => {
                        console.log("     " + (i+1) + ". " + el.href + " -> '" + el.text + "'");
                    });
                }
            } catch (e) {
                console.log("   " + selector + ": Error - " + e.message);
            }
        }

        // 5. Extract usernames using our logic
        console.log("5️⃣ Username extraction test:");

        const extractedProfiles = await page.evaluate(() => {
            const profiles = [];
            const processedHrefs = new Set();

            // Test our selectors
            const selectors = [
                'a[href*="/u/"]',
                'a[href*="/@"]',
                '[data-testid*="suggested"] a[href*="/"]',
                '[data-testid*="followed"] a[href*="/"]',
                '.profile-card a[href*="/"]',
                '.user-card a[href*="/"]'
            ];

            selectors.forEach(selector => {
                try {
                    const elements = document.querySelectorAll(selector);
                    elements.forEach(element => {
                        const href = element.getAttribute('href');
                        if (href && !processedHrefs.has(href)) {
                            processedHrefs.add(href);
                            const username = extractUsernameFromHref(href);
                            if (username && isValidUsername(username)) {
                                profiles.push(username);
                            }
                        }
                    });
                } catch (e) {
                    // Skip
                }
            });

            // Helper functions
            function extractUsernameFromHref(href) {
                if (href.startsWith('/u/')) {
                    return href.replace('/u/', '').split('/')[0].split('?')[0];
                } else if (href.startsWith('/@')) {
                    return href.replace('/@', '').split('/')[0].split('?')[0];
                } else if (href.startsWith('/') && href.length > 1 &&
                          !href.includes('/auth/') && !href.includes('/search') &&
                          !href.includes('/explore') && !href.includes('/discover') &&
                          !href.includes('/browse') && !href.includes('/my') &&
                          !href.includes('/settings') && !href.includes('/notifications') &&
                          !href.includes('/support') && !href.includes('/help')) {
                    return href.replace('/', '').split('/')[0].split('?')[0];
                }
                return null;
            }

            function isValidUsername(username) {
                return username &&
                       username.length >= 2 &&
                       username.length <= 50 &&
                       !username.includes('#') &&
                       !username.includes('?') &&
                       /^[a-zA-Z0-9_.]+$/.test(username);
            }

            return profiles;
        });

        console.log("   Extracted profiles:", extractedProfiles.length);
        console.log("   Profiles:", extractedProfiles.slice(0, 10));

        const hasPeytonInExtracted = extractedProfiles.some(p => p.includes('peyton'));
        console.log("   Contains peyton:", hasPeytonInExtracted);

        console.log(JSON.stringify({
            success: !isCloudflare,
            cloudflare_detected: isCloudflare,
            peyton_references_found: hasPeyton,
            peyton_links_found: peytonLinks.length,
            total_links: allLinks.length,
            extracted_profiles: extractedProfiles.length,
            peyton_in_extracted: hasPeytonInExtracted,
            extracted_sample: extractedProfiles.slice(0, 5)
        }));

    } catch (error) {
        console.log("❌ Test failed:", error.message);
        console.log(JSON.stringify({
            success: false,
            error: error.message
        }));
    } finally {
        await browser.close();
    }
})();
JS;

file_put_contents($testScript, $testCode);

echo "🚀 Running comprehensive OFTV extraction test...\n";
$result = shell_exec("cd " . __DIR__ . "/Laravel && node test-oftv-debug.js 2>&1");

if ($result) {
    echo "📄 Test Results:\n";
    $lines = explode("\n", trim($result));
    foreach ($lines as $line) {
        echo "   {$line}\n";
    }
} else {
    echo "❌ Test failed to run\n";
}

unlink($testScript);
echo "\n==========================\n";
echo "🧪 OFTV EXTRACTION TEST COMPLETE\n";
echo "==========================\n\n";
