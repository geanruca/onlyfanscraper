<?php

require __DIR__ . '/Laravel/vendor/autoload.php';

$app = require __DIR__ . '/Laravel/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🔍 SIMPLE OFTV TEST\n";
echo "==================\n\n";

$testScript = __DIR__ . '/Laravel/simple-oftv.js';

$testCode = <<<JS
const { chromium } = require("playwright");

(async () => {
    const browser = await chromium.launch({
        headless: true,
        args: [
            "--no-sandbox",
            "--disable-setuid-sandbox",
            "--user-agent=Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
        ]
    });

    const page = await browser.newPage();

    try {
        console.log("🌐 Loading https://onlyfans.com/oftv");

        await page.goto("https://onlyfans.com/oftv", { timeout: 60000 });

        console.log("⏳ Waiting for content...");
        await page.waitForTimeout(5000);

        const title = await page.title();
        console.log("📄 Page title: " + title);

        // Check for Cloudflare
        if (title.includes("Just a moment") || title.includes("cloudflare")) {
            console.log("🚫 CLOUDFLARE BLOCKING ACCESS");
            await browser.close();
            return;
        }

        console.log("✅ Page loaded successfully");

        // Check for peyton references
        const content = await page.content();
        const hasPeyton = content.includes("peyton");
        console.log("🔍 Contains 'peyton': " + hasPeyton);

        if (hasPeyton) {
            console.log("✅ Peyton found in page content!");
        } else {
            console.log("❌ Peyton NOT found in page content");
        }

        // Find all links
        const links = await page.$$eval('a[href]', anchors => {
            return anchors.map(a => ({
                href: a.href,
                text: a.textContent.trim()
            }));
        });

        console.log("📊 Total links found: " + links.length);

        // Find peyton links
        const peytonLinks = links.filter(link =>
            link.href.includes('peyton') || link.text.includes('peyton')
        );

        console.log("🎯 Peyton-related links: " + peytonLinks.length);

        peytonLinks.forEach((link, i) => {
            console.log("  " + (i+1) + ". " + link.href + " -> '" + link.text + "'");
        });

        console.log(JSON.stringify({
            success: true,
            peyton_found: hasPeyton,
            total_links: links.length,
            peyton_links: peytonLinks.length
        }));

    } catch (error) {
        console.log("❌ Error: " + error.message);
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

echo "🚀 Running simple OFTV test...\n";
$result = shell_exec("cd " . __DIR__ . "/Laravel && node simple-oftv.js 2>&1");

if ($result) {
    echo "📄 Results:\n";
    echo $result;
} else {
    echo "❌ Test failed to run\n";
}

unlink($testScript);
