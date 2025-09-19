const { chromium } = require("playwright");

(async () => {
    // Anti-bot configuration
    const userAgents = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:109.0) Gecko/20100101 Firefox/121.0',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Safari/537.36 Edg/119.0.0.0'
    ];

    const randomUserAgent = userAgents[Math.floor(Math.random() * userAgents.length)];

    // Proxy configuration (add your proxies here)
    const proxies = [
        // Add your residential proxy servers here for best results:
        // 'http://username:password@proxy1.residential-proxy.com:8080',
        // 'http://username:password@proxy2.residential-proxy.com:8080',
        // Or load from environment variable:
        ...(process.env.ONLYFANS_PROXIES ? process.env.ONLYFANS_PROXIES.split(',') : []),
    ];

    const useProxy = proxies.length > 0;
    const randomProxy = useProxy ? proxies[Math.floor(Math.random() * proxies.length)] : null;

    console.log(`🔄 Using proxy: ${useProxy ? randomProxy : 'Direct connection'}`);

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
            // Enhanced anti-detection for Cloudflare bypass
            "--disable-blink-features=AutomationControlled",
            "--disable-component-extensions-with-background-pages",
            "--disable-ipc-flooding-protection",
            "--disable-renderer-backgrounding",
            "--disable-backgrounding-occluded-windows",
            "--disable-features=TranslateUI",
            "--disable-features=BlinkGenPropertyTrees",
            "--no-default-browser-check",
            "--no-first-run",
            "--disable-default-apps",
            "--disable-infobars",
            "--disable-features=VizDisplayCompositor",
            "--user-agent=Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
        ]
    });

    let page;
    const profiles = [];

    try {
        // Create context with enhanced anti-bot settings
        const contextConfig = {
            userAgent: randomUserAgent,
            viewport: { width: 1920, height: 1080 },
            deviceScaleFactor: 1,
            hasTouch: false,
            isMobile: false,
            locale: 'en-US',
            timezoneId: 'America/New_York',
            permissions: [],
            geolocation: undefined,
            // Additional stealth options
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
        };

        // Add proxy if available
        if (useProxy && randomProxy) {
            const proxyUrl = new URL(randomProxy);
            contextConfig.proxy = {
                server: `${proxyUrl.protocol}//${proxyUrl.host}`,
                username: proxyUrl.username || undefined,
                password: proxyUrl.password || undefined,
            };
        }

        const context = await browser.newContext(contextConfig);

        page = await context.newPage();

        // Remove automation indicators
        await page.addInitScript(() => {
            // Remove webdriver property
            Object.defineProperty(navigator, 'webdriver', {
                get: () => undefined,
            });

            // Mock plugins and languages
            Object.defineProperty(navigator, 'plugins', {
                get: () => [1, 2, 3, 4, 5],
            });

            Object.defineProperty(navigator, 'languages', {
                get: () => ['en-US', 'en'],
            });

            // Mock screen properties
            Object.defineProperty(screen, 'availHeight', {
                get: () => 1040,
            });

            Object.defineProperty(screen, 'availWidth', {
                get: () => 1920,
            });
        });

        // Set comprehensive headers to mimic real browser
        await page.setExtraHTTPHeaders({
            'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'Accept-Language': 'en-US,en;q=0.9',
            'Accept-Encoding': 'gzip, deflate, br',
            'Cache-Control': 'no-cache',
            'Pragma': 'no-cache',
            'Sec-Ch-Ua': '"Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"',
            'Sec-Ch-Ua-Mobile': '?0',
            'Sec-Ch-Ua-Platform': '"Windows"',
            'Sec-Fetch-Dest': 'document',
            'Sec-Fetch-Mode': 'navigate',
            'Sec-Fetch-Site': 'none',
            'Sec-Fetch-User': '?1',
            'Upgrade-Insecure-Requests': '1',
            'DNT': '1',
            'Sec-Purpose': 'prefetch'
        });

        // Add session cookie for public profile access
        const sessionCookie = process.env.ONLYFANS_SESSION_COOKIE;
        if (sessionCookie) {
            await page.context().addCookies([{
                name: 'session',
                value: sessionCookie,
                domain: 'onlyfans.com',
                path: '/',
                httpOnly: true,
                secure: true
            }]);
            console.log('🍪 Added session cookie for public profile access');
        } else {
            console.log('⚠️ No session cookie provided - using direct access');
        }

        console.log("🌐 Navigating to OnlyFans with anti-bot measures...");
        console.log(`🤖 Using User-Agent: ${randomUserAgent}`);

        // Navigate to OnlyFans homepage first to establish session
        console.log("🌐 Establishing session with OnlyFans...");

        // First, try to navigate with longer timeout to handle Cloudflare
        await page.goto("https://onlyfans.com", {
            waitUntil: "domcontentloaded",
            timeout: 60000 // Increased to 60 seconds for Cloudflare
        });

        // Wait for potential Cloudflare challenge to complete
        console.log("⏳ Waiting for Cloudflare challenge (if any)...");
        await page.waitForTimeout(5000); // Wait 5 seconds for challenge

        // Check if we're still on Cloudflare challenge page
        const currentUrl = page.url();
        const pageTitle = await page.title();

        if (pageTitle.toLowerCase().includes('cloudflare') ||
            pageTitle.toLowerCase().includes('verification') ||
            currentUrl.includes('challenge') ||
            currentUrl.includes('__cf_chl')) {

            console.log("🚫 Cloudflare challenge detected. Waiting longer...");
            await page.waitForTimeout(10000); // Wait additional 10 seconds

            // Try to interact with the page to complete challenge
            try {
                await page.mouse.move(100, 100);
                await page.waitForTimeout(2000);
                await page.mouse.click(100, 100);
                await page.waitForTimeout(5000);
            } catch (e) {
                console.log("⚠️ Could not interact with challenge page");
            }
        }

        // Add random delay to simulate human behavior
        const initialDelay = Math.random() * 4000 + 3000; // 3-7 seconds
        console.log(`⏳ Human-like delay: ${Math.round(initialDelay)}ms`);
        await page.waitForTimeout(initialDelay);

        // Check for Cloudflare or bot detection
        const pageTitle = await page.title();
        console.log(`📄 Page title: ${pageTitle}`);
        console.log(`📍 Current URL: ${page.url()}`);

        // Check page content for authentication status
        const pageContent = await page.content();
        const isLoggedIn = pageContent.includes('logout') || pageContent.includes('sign out') || pageContent.includes('my account');
        const requiresAuth = pageContent.includes('login') || pageContent.includes('sign in') || pageContent.includes('log in');

        console.log(`🔐 Authentication status: ${isLoggedIn ? 'LOGGED IN' : 'NOT LOGGED IN'}`);
        console.log(`🔒 Requires auth: ${requiresAuth ? 'YES' : 'NO'}`);

        if (pageTitle.toLowerCase().includes('cloudflare') ||
            pageTitle.toLowerCase().includes('blocked') ||
            pageTitle.toLowerCase().includes('captcha') ||
            pageTitle.toLowerCase().includes('verification')) {
            console.log("🚫 Detected Cloudflare, bot protection, or verification");
            console.log(JSON.stringify({
                success: false,
                error: "Cloudflare protection or verification detected",
                authentication_status: isLoggedIn ? 'logged_in' : 'not_logged_in',
                requires_auth: requiresAuth,
                profiles: []
            }));
            return;
        }

        // If we're not logged in but the page requires auth, that's our issue
        if (!isLoggedIn && requiresAuth) {
            console.log("🚫 Page requires authentication but we're not logged in");
            console.log(JSON.stringify({
                success: false,
                error: "Authentication required but not logged in",
                authentication_status: 'not_logged_in',
                requires_auth: true,
                profiles: []
            }));
            return;
        }

        // Navigate to discovery page
        console.log("🔍 Navigating to discovery page...");
        await page.goto("https://onlyfans.com/discover", {
            waitUntil: "domcontentloaded",
            timeout: 30000
        });

        // Wait for content to load with optimized timing
        const contentDelay = Math.random() * 2000 + 1500; // Reduced from 3-7s to 1.5-3.5s
        console.log(`⏳ Content loading delay: ${Math.round(contentDelay)}ms`);
        await page.waitForTimeout(contentDelay);

        // Debug: Check discovery page content
        const discoveryContent = await page.content();
        const hasProfiles = discoveryContent.includes('profile') || discoveryContent.includes('creator') || discoveryContent.includes('user-card');
        const hasContent = discoveryContent.length > 10000; // Basic content check

        console.log(`📊 Discovery page analysis:`);
        console.log(`   - Content length: ${discoveryContent.length} characters`);
        console.log(`   - Has profile indicators: ${hasProfiles ? 'YES' : 'NO'}`);
        console.log(`   - Has substantial content: ${hasContent ? 'YES' : 'NO'}`);

        // Log a sample of the page content for debugging
        const contentSample = discoveryContent.substring(0, 500).replace(/\s+/g, ' ').trim();
        console.log(`   - Content sample: ${contentSample}`);

        // Simulate human mouse movements and scrolling
        await simulateHumanBehavior(page);

        // Check if we got redirected or blocked
        const currentUrl = page.url();
        console.log("📍 Current URL:", currentUrl);

        if (currentUrl.includes('blocked') || currentUrl.includes('captcha') ||
            currentUrl.includes('challenge') || currentUrl.includes('verify')) {
            console.log("🚫 Detected blocking, captcha, or challenge");
            console.log(JSON.stringify({
                success: false,
                error: "Page blocked, captcha, or challenge detected",
                profiles: []
            }));
            return;
        }

        let scrollAttempts = 0;
        const maxScrollAttempts = 15; // Increased from 10 to 15
        let previousProfileCount = 0;

        console.log("🔍 Starting profile discovery...");

        // Scroll and collect profiles
        while (profiles.length < 50 && scrollAttempts < maxScrollAttempts) { // Increased target from 20 to 50
            try {
            // Extract current profiles with improved selectors
            const currentProfiles = await page.evaluate(() => {
                const foundProfiles = [];

                // More comprehensive and up-to-date selectors for OnlyFans profiles
                const selectors = [
                    // Direct profile links
                    'a[href*="/u/"]',
                    'a[href*="/@"]',
                    'a[href^="/"]',

                    // Profile/user cards and containers
                    '[data-testid*="profile"] a',
                    '[data-testid*="user"] a',
                    '[data-testid*="creator"] a',
                    '.profile-card a',
                    '.user-card a',
                    '.creator-card a',
                    '.user-item a',
                    '.profile-item a',

                    // Generic profile links in various containers
                    '[class*="profile"] a[href*="/"]',
                    '[class*="user"] a[href*="/"]',
                    '[class*="creator"] a[href*="/"]',
                    '[class*="card"] a[href*="/"]',
                    '[class*="item"] a[href*="/"]',

                    // Article and content containers
                    'article a[href*="/"]',
                    '.card a[href*="/"]',
                    '.item a[href*="/"]',
                    '.grid-item a[href*="/"]',
                    '.list-item a[href*="/"]',

                    // Specific OnlyFans selectors (may change with updates)
                    '[class*="user-link"]',
                    '[class*="profile-link"]',
                    '[data-v-*] a[href*="/"]',  // Vue.js data attributes
                    '[data-cy*="profile"] a',   // Cypress test attributes
                    '[data-qa*="user"] a',     // QA test attributes

                    // Fallback selectors
                    'div[role="link"] a[href*="/"]',
                    'span a[href*="/"]',
                    'h3 a[href*="/"]',
                    'h4 a[href*="/"]'
                ];

                let totalElementsFound = 0;
                let profilesFoundBySelector = {};

                selectors.forEach(selector => {
                    try {
                        const elements = document.querySelectorAll(selector);
                        const elementsCount = elements.length;

                        if (elementsCount > 0) {
                            profilesFoundBySelector[selector] = elementsCount;
                            totalElementsFound += elementsCount;

                            elements.forEach(element => {
                                const href = element.getAttribute('href');
                                if (href) {
                                    // Extract username from various URL patterns
                                    let username = '';

                                    if (href.startsWith('/u/')) {
                                        username = href.replace('/u/', '').split('/')[0].split('?')[0];
                                    } else if (href.startsWith('/@')) {
                                        username = href.replace('/@', '').split('/')[0].split('?')[0];
                                    } else if (href.startsWith('/') && href.length > 1 && !href.includes('/auth/') &&
                                              !href.includes('/search') && !href.includes('/explore') &&
                                              !href.includes('/discover') && !href.includes('/browse') &&
                                              !href.includes('/my') && !href.includes('/settings')) {
                                        username = href.replace('/', '').split('/')[0].split('?')[0];
                                    }

                                    if (username && username.length >= 3 && username.length <= 30 &&
                                        !foundProfiles.includes(username) &&
                                        !username.includes('.') &&
                                        !username.includes('#') &&
                                        !username.includes('?') &&
                                        /^[a-zA-Z0-9_]+$/.test(username)) {
                                        foundProfiles.push(username);
                                    }
                                }
                            });
                        }
                    } catch (e) {
                        // Skip problematic selectors
                    }
                });

                // Debug selector effectiveness
                console.log(`🔍 Selector analysis: ${totalElementsFound} elements found, ${foundProfiles.length} valid profiles`);
                if (Object.keys(profilesFoundBySelector).length > 0) {
                    console.log(`📊 Working selectors:`, profilesFoundBySelector);
                }

                return foundProfiles;
            });

                // Add new profiles to our collection
                currentProfiles.forEach(username => {
                    if (!profiles.includes(username) && username.length > 2) {
                        profiles.push(username);
                    }
                });

                console.log(`📊 Scroll ${scrollAttempts + 1}: Found ${profiles.length} unique profiles so far`);

                // If we didn't find new profiles in this scroll, try scrolling more
                if (profiles.length === previousProfileCount && scrollAttempts > 2) {
                    console.log("⚠️  No new profiles found, might need different approach");
                    break;
                }

                previousProfileCount = profiles.length;

                // Scroll down to load more content
                await page.evaluate(() => {
                    window.scrollTo(0, document.body.scrollHeight);
                });

                // Wait for new content to load
                await page.waitForTimeout(1500); // Reduced from 3000ms to 1500ms

                scrollAttempts++;

            } catch (error) {
                console.log(`❌ Error during scroll ${scrollAttempts + 1}:`, error.message);
                break;
            }
        }

        // If we found very few profiles, try a fallback approach
        if (profiles.length < 5) {
            console.log("🔄 Trying fallback approach...");

            // Try different URLs that might have more profiles
            const fallbackUrls = [
                "https://onlyfans.com/browse",
                "https://onlyfans.com/explore"
            ];

            for (const url of fallbackUrls) {
                try {
                    console.log(`🌐 Trying ${url}...`);
                    await page.goto(url, { waitUntil: "domcontentloaded", timeout: 15000 });
                    await page.waitForTimeout(3000);

                    const fallbackProfiles = await page.evaluate(() => {
                        const found = [];
                        const links = document.querySelectorAll('a[href*="/"]');
                        links.forEach(link => {
                            const href = link.getAttribute('href');
                            if (href && href.startsWith('/') && href.length > 2) {
                                const username = href.replace('/', '').split('/')[0].split('?')[0];
                                if (username && username.length > 2 && !found.includes(username)) {
                                    found.push(username);
                                }
                            }
                        });
                        return found.slice(0, 10); // Limit to 10 per page
                    });

                    fallbackProfiles.forEach(username => {
                        if (!profiles.includes(username)) {
                            profiles.push(username);
                        }
                    });

                    console.log(`📊 Found ${fallbackProfiles.length} profiles from ${url}`);

                    if (profiles.length >= 10) break;

                } catch (error) {
                    console.log(`❌ Error with ${url}:`, error.message);
                }
            }
        }

            // Remove duplicates and limit to reasonable number
            const uniqueProfiles = [...new Set(profiles)].slice(0, 50); // Increased from 20 to 50

            console.log(`✅ Discovery complete! Found ${uniqueProfiles.length} unique profiles`);

        // Output result with anti-bot status
        const result = {
            success: uniqueProfiles.length > 0,
            discovered_count: uniqueProfiles.length,
            target_count: 10,
            message: uniqueProfiles.length > 0
                ? `Successfully discovered ${uniqueProfiles.length} profiles from OnlyFans`
                : "No profiles discovered - OnlyFans may require authentication or has changed its page structure",
            profiles: uniqueProfiles,
            method: "playwright_discovery",
            anti_bot_measures: {
                user_agent_rotation: true,
                proxy_support: useProxy,
                human_behavior_simulation: true,
                automation_indicators_removed: true,
                session_cookie_support: !!process.env.ONLYFANS_SESSION_COOKIE,
                detection_bypassed: page.url().includes('onlyfans.com') && !page.url().includes('blocked')
            },
            proxy_used: useProxy ? randomProxy : 'Direct connection'
        };

        console.log(JSON.stringify(result, null, 2));

    } catch (error) {
        console.error("❌ Discovery failed:", error.message);

        const errorResult = {
            success: false,
            error: error.message,
            profiles: profiles.slice(0, 10), // Return any profiles we found
            count: Math.min(profiles.length, 10),
            method: "playwright_discovery"
        };

        console.log(JSON.stringify(errorResult, null, 2));
    } finally {
        if (page) {
            await page.close().catch(() => {});
        }
        if (browser) {
            await browser.close().catch(() => {});
        }
    }
})().catch(error => {
    console.error("💥 Fatal error:", error.message);
    console.log(JSON.stringify({
        success: false,
        error: error.message,
        profiles: [],
        count: 0,
        method: "playwright_discovery"
    }));
});

// Human behavior simulation function
async function simulateHumanBehavior(page) {
    console.log("🎭 Simulating human behavior...");

    try {
        // Random mouse movements
        const viewport = await page.viewportSize();
        const randomX = Math.random() * viewport.width;
        const randomY = Math.random() * viewport.height;

        await page.mouse.move(randomX, randomY);
        await page.waitForTimeout(Math.random() * 1000 + 500);

        // Simulate reading by moving mouse to different areas
        const readingMoves = Math.floor(Math.random() * 3) + 2;
        for (let i = 0; i < readingMoves; i++) {
            const readX = Math.random() * viewport.width;
            const readY = Math.random() * (viewport.height * 0.8) + (viewport.height * 0.1);
            await page.mouse.move(readX, readY, { steps: 10 });
            await page.waitForTimeout(Math.random() * 2000 + 1000);
        }

        // Simulate scrolling behavior
        await page.evaluate(() => {
            // Smooth scroll to simulate reading
            window.scrollTo({
                top: window.innerHeight * 0.3,
                behavior: 'smooth'
            });
        });

        await page.waitForTimeout(Math.random() * 2000 + 1500);

        console.log("✅ Human behavior simulation completed");
    } catch (error) {
        console.log("⚠️  Human behavior simulation failed, continuing anyway");
    }
}
