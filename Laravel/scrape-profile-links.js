const { chromium } = require("playwright");

/**
 * OnlyFans Profile Link Scraper
 *
 * This script scrapes linked profiles from a given OnlyFans profile page.
 * It uses Playwright for browser automation and includes anti-bot measures.
 */

// Configuration constants
const CONFIG = {
    // Anti-bot user agents for rotation
    USER_AGENTS: [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:109.0) Gecko/20100101 Firefox/121.0',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15'
    ],

    // Browser launch arguments for stealth
    BROWSER_ARGS: [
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
        "--disable-renderer-backgrounding"
    ]
};

/**
 * Get random item from array
 */
function getRandomItem(array) {
    return array[Math.floor(Math.random() * array.length)];
}

/**
 * Validate and get username from command line arguments
 */
function getUsername() {
    const username = process.argv[2];
    if (!username) {
        const errorResponse = {
            success: false,
            error: "Username argument is required",
            profiles: []
        };
        console.error("❌ Error: Username is required");
        console.log(JSON.stringify(errorResponse));
        process.exit(1);
    }
    return username;
}

/**
 * Setup anti-bot configuration
 */
function setupAntiBotConfig() {
    const proxies = (process.env.ONLYFANS_PROXIES ? process.env.ONLYFANS_PROXIES.split(',') : []);
    const useProxy = proxies.length > 0;

    return {
        userAgent: getRandomItem(CONFIG.USER_AGENTS),
        proxy: useProxy ? getRandomItem(proxies) : null,
        useProxy
    };
}

(async () => {
    const username = getUsername();
    const antiBotConfig = setupAntiBotConfig();

    console.log(`🔍 Scraping profile: ${username}`);
    console.log(`🔄 Using proxy: ${antiBotConfig.useProxy ? antiBotConfig.proxy : 'Direct connection'}`);

    const browser = await chromium.launch({
        headless: true,
        args: CONFIG.BROWSER_ARGS.concat([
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
            "--disable-component-extensions-with-background-pages",
            "--disable-features=TranslateUI",
            "--disable-features=BlinkGenPropertyTrees",
            "--user-agent=Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
            // Additional stealth arguments
            "--disable-ipc-flooding-protection",
            "--disable-renderer-backgrounding",
            "--disable-backgrounding-occluded-windows",
            "--disable-features=VizDisplayCompositor",
            "--disable-blink-features=AutomationControlled",
            "--disable-component-extensions-with-background-pages",
            "--disable-features=TranslateUI",
            "--disable-features=BlinkGenPropertyTrees",
            "--no-default-browser-check",
            "--no-first-run",
            "--disable-default-apps",
            "--disable-infobars"
        ])
    });

    let page;
    const linkedProfiles = [];

    try {
        // Create context with anti-bot settings
        const contextConfig = {
            userAgent: antiBotConfig.userAgent,
            viewport: { width: 1920, height: 1080 },
            deviceScaleFactor: 1,
            hasTouch: false,
            isMobile: false,
            locale: 'en-US',
            timezoneId: 'America/New_York'
        };

        // Add proxy if available
        if (antiBotConfig.useProxy && antiBotConfig.proxy) {
            const proxyUrl = new URL(antiBotConfig.proxy);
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
            Object.defineProperty(navigator, 'webdriver', { get: () => undefined });
            Object.defineProperty(navigator, 'plugins', { get: () => [1, 2, 3, 4, 5] });
            Object.defineProperty(navigator, 'languages', { get: () => ['en-US', 'en'] });
        });

        // Add session cookie for authentication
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
            console.log('🍪 Added session cookie');
        }

        // Navigate to the profile page with Cloudflare handling
        const profileUrl = `https://onlyfans.com/${username}`;
        console.log(`🌐 Visiting: ${profileUrl}`);

        await page.goto(profileUrl, {
            waitUntil: "domcontentloaded",
            timeout: 60000 // 60 seconds for Cloudflare
        });

        // Wait for potential Cloudflare challenge
        console.log("⏳ Waiting for Cloudflare challenge (if any)...");
        await page.waitForTimeout(5000);

        // Check if we're on Cloudflare challenge
        const currentUrl = page.url();
        const pageTitle = await page.title();

        if (pageTitle.toLowerCase().includes('cloudflare') ||
            pageTitle.toLowerCase().includes('blocked') ||
            pageTitle.toLowerCase().includes('captcha') ||
            pageTitle.toLowerCase().includes('verification') ||
            currentUrl.includes('__cf_chl') ||
            currentUrl.includes('challenge')) {

            console.log("🚫 Cloudflare challenge detected. Attempting to bypass...");

            // Wait longer for challenge to complete
            await page.waitForTimeout(15000);

            // Try to interact with the page
            try {
                await page.mouse.move(100, 100);
                await page.waitForTimeout(2000);
                await page.mouse.click(100, 100);
                await page.waitForTimeout(8000);
            } catch (e) {
                console.log("⚠️ Could not interact with challenge page");
            }

            // Check again after interaction
            const newTitle = await page.title();
            const newUrl = page.url();

            if (newTitle.toLowerCase().includes('cloudflare') ||
                newUrl.includes('__cf_chl')) {
                console.log("❌ Cloudflare bypass failed");
                console.log(JSON.stringify({
                    success: false,
                    error: "Cloudflare challenge not completed",
                    profiles: []
                }));
                return;
            }
        }

        // Add delay for content to load
        const delay = Math.random() * 2000 + 1000; // 1-3 seconds
        console.log(`⏳ Waiting ${Math.round(delay)}ms for content to load`);
        await page.waitForTimeout(delay);

        console.log("✅ Page loaded successfully");
        console.log(`📄 Page title: ${pageTitle}`);

        // Check if this is a private profile
        const isPrivate = await page.evaluate(() => {
            const pageContent = document.body.textContent || '';

            // Check for private profile indicators
            const privateIndicators = [
                'subscribe to unlock',
                'this account is private',
                'private account',
                'unlock this profile',
                'join to see',
                'subscribe to view',
                'onlyfans.com/my',
                'upgrade to see'
            ];

            return privateIndicators.some(indicator =>
                pageContent.toLowerCase().includes(indicator.toLowerCase())
            );
        });

        console.log(`🔒 Is private profile: ${isPrivate}`);

        if (isPrivate) {
            console.log("🚫 Skipping private profile - cannot extract links");
            console.log(JSON.stringify({
                success: false,
                error: "Profile is private",
                profiles: []
            }));
            return;
        }

        console.log("✅ Profile is public - proceeding with link extraction");

        // Extract linked profiles from the page with optimized selectors
        console.log("🔍 Extracting linked profiles with optimized selectors...");

        // Optional debugging for specific usernames during development
        const debugUsernames = ['peyton.kinsly', 'peyton', 'kinsly'];
        const pageContent = await page.content();
        const hasDebugUsernames = debugUsernames.some(name => pageContent.includes(name));
        if (hasDebugUsernames) {
            console.log(`🔍 DEBUG: Page contains references to debug usernames`);
        }

        const foundProfiles = await page.evaluate(() => {
            const profiles = [];
            const processedHrefs = new Set();

            // DEBUG: Log all links on the page
            console.log('🔍 DEBUG: Total links found on page:', document.querySelectorAll('a[href]').length);

            // High-priority selectors (most likely to contain profile links)
            const prioritySelectors = [
                // Direct profile links - highest priority
                'a[href*="/u/"]',
                'a[href*="/@"]',

                // Profile/follower sections
                '[data-testid*="suggested"] a[href*="/"]',
                '[data-testid*="followed"] a[href*="/"]',
                '[data-testid*="following"] a[href*="/"]',
                '[data-testid*="profile"] a[href*="/"]',
                '[data-testid*="user"] a[href*="/"]',

                // Profile cards and containers
                '.profile-card a[href*="/"]',
                '.user-card a[href*="/"]',
                '.creator-card a[href*="/"]',
                '.card a[href*="/"]',

                // Generic profile/user links in containers
                '[class*="profile"] a[href*="/"]',
                '[class*="user"] a[href*="/"]',
                '[class*="creator"] a[href*="/"]'
            ];

            // Process high-priority selectors first
            prioritySelectors.forEach(selector => {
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
                    // Skip problematic selectors
                }
            });

            // Fallback selectors for additional profiles
            const fallbackSelectors = [
                'article a[href*="/"]',
                '.item a[href*="/"]',
                '.grid-item a[href*="/"]',
                'div[role="link"] a[href*="/"]'
            ];

            fallbackSelectors.forEach(selector => {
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
                    // Skip problematic selectors
                }
            });

            // Helper function to extract username from href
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

            // Helper function to validate username
            function isValidUsername(username) {
                return username &&
                       username.length >= 2 && // Reduced minimum length
                       username.length <= 50 && // Increased max length for usernames with dots
                       !username.includes('#') &&
                       !username.includes('?') &&
                       /^[a-zA-Z0-9_.]+$/.test(username); // Allow dots and underscores
            }

            // Remove duplicates and return results
            return [...new Set(profiles)].slice(0, 100); // Increased limit for more profiles
        });

        // Add found profiles to our collection
        foundProfiles.forEach(profileUsername => {
            if (!linkedProfiles.includes(profileUsername) && profileUsername !== username) {
                linkedProfiles.push(profileUsername);
            }
        });

        console.log(`✅ Found ${linkedProfiles.length} linked profiles from ${username}`);

        // If we found very few profiles, try multiple scroll attempts to find more
        if (linkedProfiles.length < 20) {
            console.log("🔄 Scrolling to find more profiles...");

            // Try multiple scroll positions for better coverage
            const scrollAttempts = 3;
            for (let attempt = 1; attempt <= scrollAttempts; attempt++) {
                try {
                    // Scroll to different positions
                    await page.evaluate((attemptNum) => {
                        const scrollHeight = document.body.scrollHeight;
                        const scrollPosition = (scrollHeight / scrollAttempts) * attemptNum;
                        window.scrollTo(0, scrollPosition);
                    }, attempt);

                    // Wait for content to load
                    await page.waitForTimeout(1000); // Reduced from 3000ms

                    // Extract profiles at this scroll position
                    const additionalProfiles = await page.evaluate(() => {
                        const profiles = [];
                        const processedHrefs = new Set();

                        // Quick extraction of any new profile links
                        const quickSelectors = [
                            'a[href*="/u/"]',
                            'a[href*="/@"]',
                            '.card a[href*="/"]',
                            '[class*="profile"] a[href*="/"]'
                        ];

                        quickSelectors.forEach(selector => {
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
                                // Skip problematic selectors
                            }
                        });

                        // Helper functions (defined in page context)
                        function extractUsernameFromHref(href) {
                            if (href.startsWith('/u/')) {
                                return href.replace('/u/', '').split('/')[0].split('?')[0];
                            } else if (href.startsWith('/@')) {
                                return href.replace('/@', '').split('/')[0].split('?')[0];
                            } else if (href.startsWith('/') && href.length > 1 &&
                                      !href.includes('/auth/') && !href.includes('/search') &&
                                      !href.includes('/explore') && !href.includes('/discover') &&
                                      !href.includes('/browse') && !href.includes('/my') &&
                                      !href.includes('/settings') && !href.includes('/notifications')) {
                                return href.replace('/', '').split('/')[0].split('?')[0];
                            }
                            return null;
                        }

                        function isValidUsername(username) {
                            return username &&
                                   username.length >= 2 &&
                                   username.length <= 30 &&
                                   !username.includes('.') &&
                                   !username.includes('#') &&
                                   !username.includes('?') &&
                                   /^[a-zA-Z0-9_]+$/.test(username);
                        }

                        return [...new Set(profiles)];
                    });

                    // Add new profiles (avoid duplicates)
                    additionalProfiles.forEach(profileUsername => {
                        if (!linkedProfiles.includes(profileUsername) && profileUsername !== username) {
                            linkedProfiles.push(profileUsername);
                        }
                    });

                    console.log(`📊 Scroll ${attempt}/${scrollAttempts}: ${linkedProfiles.length} total profiles`);

                    // If we have enough profiles, stop scrolling
                    if (linkedProfiles.length >= 50) {
                        break;
                    }

                } catch (error) {
                    console.log(`⚠️  Scroll attempt ${attempt} failed:`, error.message);
                }
            }

            console.log(`📊 After scrolling: ${linkedProfiles.length} total linked profiles`);
        }

        // Return results
        const result = {
            success: linkedProfiles.length > 0,
            source_username: username,
            profiles_found: linkedProfiles.length,
            profiles: linkedProfiles.slice(0, 75), // Increased limit to 75 profiles per source for maximum coverage
            method: "profile_links_scraping",
            anti_bot_measures: {
                user_agent_rotation: true,
                proxy_support: antiBotConfig.useProxy,
                session_cookie_support: !!process.env.ONLYFANS_SESSION_COOKIE
            }
        };

        console.log(JSON.stringify(result, null, 2));

    } catch (error) {
        console.error("❌ Profile scraping failed:", error.message);

        const errorResult = {
            success: false,
            error: error.message,
            source_username: username,
            profiles_found: 0,
            profiles: [],
            method: "profile_links_scraping"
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
        profiles_found: 0,
        method: "profile_links_scraping"
    }));
});
