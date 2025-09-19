const { chromium } = require("playwright");

(async () => {
    const browser = await chromium.launch({
        headless: true,
        args: ["--no-sandbox", "--disable-setuid-sandbox"]
    });

    try {
        const page = await browser.newPage();

        // Set user agent
        await page.setExtraHTTPHeaders({
            'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        });

        // Navigate to OnlyFans discovery page
        await page.goto("https://onlyfans.com/onlyfans", {
            waitUntil: "networkidle",
            timeout: 5000
        });

        // Wait for content to load
        await page.waitForTimeout(3000);

        const profiles = [];
        let scrollAttempts = 0;
        const maxScrollAttempts = 20;

        // Scroll down to load more profiles
        while (profiles.length < 50 && scrollAttempts < maxScrollAttempts) {
            // Extract profile usernames from current page
            const currentProfiles = await page.evaluate(() => {
                // Try multiple selectors to find profile elements
                const selectors = [
                    "[data-testid='profile-card']",
                    ".profile-card",
                    "[class*='profile']",
                    "[class*='user']",
                    "[class*='creator']",
                    "[class*='model']",
                    "a[href*='/u/']",
                    "[class*='card']"
                ];

                const profileElements = [];
                selectors.forEach(selector => {
                    const elements = document.querySelectorAll(selector);
                    profileElements.push(...elements);
                });

                const usernames = [];

                profileElements.forEach(element => {
                    // Try to find username in various ways
                    const usernameSelectors = [
                        "[data-testid='username']",
                        ".username",
                        "[class*='username']",
                        "a[href*='/u/']",
                        "[class*='name']",
                        "[class*='title']"
                    ];

                    let usernameElement = null;
                    usernameSelectors.forEach(selector => {
                        if (!usernameElement) {
                            usernameElement = element.querySelector(selector);
                        }
                    });

                    if (usernameElement) {
                        let username = null;

                        // Try text content first
                        if (usernameElement.textContent) {
                            username = usernameElement.textContent.trim();
                        }

                        // Try href attribute
                        if (!username && usernameElement.getAttribute('href')) {
                            const href = usernameElement.getAttribute('href');
                            const match = href.match(/\/u\/([^\/]+)/);
                            if (match) {
                                username = match[1];
                            }
                        }

                        // Try data attributes
                        if (!username) {
                            username = usernameElement.getAttribute('data-username') ||
                                      usernameElement.getAttribute('data-user') ||
                                      usernameElement.getAttribute('data-name');
                        }

                        if (username && username.length > 2 && username.length < 50 && /^[a-zA-Z0-9_]+$/.test(username)) {
                            usernames.push(username);
                        }
                    }
                });

                return usernames;
            });

            // Add new profiles
            currentProfiles.forEach(username => {
                if (!profiles.some(p => p.username === username)) {
                    profiles.push({ username: username });
                }
            });

            // Scroll down
            await page.evaluate(() => {
                window.scrollBy(0, window.innerHeight);
            });

            // Wait for new content to load
            await page.waitForTimeout(2000);
            scrollAttempts++;

            console.log(`Scroll attempt ${scrollAttempts}: Found ${profiles.length} profiles so far`);
        }

        console.log(JSON.stringify({
            success: true,
            profiles: profiles.slice(0, 50),
            totalFound: profiles.length
        }));

    } catch (error) {
        console.log(JSON.stringify({
            success: false,
            error: error.message,
            profiles: []
        }));
    } finally {
        await browser.close();
    }
})();

