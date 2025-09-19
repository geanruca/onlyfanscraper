<?php

echo "🌐 Testing basic OnlyFans access...\n\n";

$jsCode = <<<JS
const { chromium } = require("playwright");

(async () => {
    const browser = await chromium.launch({
        headless: true,
        args: ["--no-sandbox", "--user-agent=Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36"]
    });

    const page = await browser.newPage();

    try {
        console.log("Loading OnlyFans...");
        await page.goto("https://onlyfans.com/oftv", { timeout: 30000 });

        await page.waitForTimeout(3000);

        const title = await page.title();
        console.log("Page title: " + title);

        if (title.includes("Just a moment")) {
            console.log("CLOUDFLARE BLOCKING");
        } else {
            console.log("Page loaded successfully");

            const content = await page.content();
            const hasPeyton = content.includes("peyton");

            console.log("Contains peyton: " + hasPeyton);

            if (hasPeyton) {
                console.log("SUCCESS: Peyton found!");
            } else {
                console.log("FAILURE: Peyton not found");
            }
        }

    } catch (error) {
        console.log("Error: " + error.message);
    } finally {
        await browser.close();
    }
})();
JS;

file_put_contents('/home/gerar/code/onlyfansapi/Laravel/test.js', $jsCode);

$result = shell_exec('cd /home/gerar/code/onlyfansapi/Laravel && node test.js 2>&1');

echo "Results:\n";
echo $result;

unlink('/home/gerar/code/onlyfansapi/Laravel/test.js');
