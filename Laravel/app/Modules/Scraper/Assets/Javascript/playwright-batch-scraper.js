const { chromium } = require('playwright');

class BatchOnlyFansScraper {
    constructor() {
        this.browser = null;
        this.context = null;
        this.page = null;
        this.isInitialized = false;
    }

    async initialize() {
        if (this.isInitialized) return true;

        try {
            console.error('🎭 Initializing Batch OnlyFans Scraper...');

            // Anti-bot browser configuration
            const userAgents = [
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:109.0) Gecko/20100101 Firefox/121.0',
                'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15'
            ];

            const randomUserAgent = userAgents[Math.floor(Math.random() * userAgents.length)];

            // Launch browser with essential stealth arguments
            console.error('🚀 Launching browser with stealth mode...');
            this.browser = await chromium.launch({
                headless: true,
                args: [
                    '--no-sandbox',
                    '--disable-setuid-sandbox',
                    '--disable-dev-shm-usage',
                    '--disable-web-security',
                    '--disable-features=VizDisplayCompositor',
                    '--disable-blink-features=AutomationControlled',
                    '--disable-extensions',
                    '--disable-plugins',
                    '--disable-default-apps',
                    '--no-first-run',
                    '--disable-background-timer-throttling',
                    '--disable-backgrounding-occluded-windows',
                    '--disable-renderer-backgrounding',
                    '--disable-hang-monitor',
                    '--disable-ipc-flooding-protection',
                    '--disable-popup-blocking',
                    '--disable-background-networking',
                    '--no-default-browser-check',
                    '--mute-audio',
                    '--disable-sync',
                    '--disable-translate',
                    '--disable-logging',
                    '--disable-login-animations',
                    '--disable-notifications',
                    '--disable-permissions-api',
                    '--disable-session-crashed-bubble',
                    '--disable-infobars',
                    '--user-agent=Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
                ]
            });

            this.context = await this.browser.newContext({
                userAgent: randomUserAgent,
                viewport: { width: 1920, height: 1080 },
                deviceScaleFactor: 1,
                hasTouch: false,
                isMobile: false,
                locale: 'en-US',
                timezoneId: 'America/New_York',
                permissions: [],
                geolocation: undefined,
                extraHTTPHeaders: {
                    'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
                    'Accept-Language': 'en-US,en;q=0.9',
                    'Accept-Encoding': 'gzip, deflate, br',
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache',
                    'Sec-Ch-Ua': `"Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"`,
                    'Sec-Ch-Ua-Mobile': '?0',
                    'Sec-Ch-Ua-Platform': `"Windows"`,
                    'Sec-Fetch-Dest': 'document',
                    'Sec-Fetch-Mode': 'navigate',
                    'Sec-Fetch-Site': 'none',
                    'Sec-Fetch-User': '?1',
                    'Upgrade-Insecure-Requests': '1',
                    'DNT': '1',
                    'Sec-Purpose': 'prefetch'
                }
            });

            this.page = await this.context.newPage();

            // Advanced Cloudflare bypass measures
            await this.page.addInitScript(() => {
                // Remove all automation indicators
                Object.defineProperty(navigator, 'webdriver', {
                    get: () => undefined,
                });

                // Mock comprehensive browser fingerprint
                Object.defineProperty(navigator, 'plugins', {
                    get: () => [
                        { name: 'Chrome PDF Plugin', description: 'Portable Document Format', filename: 'internal-pdf-viewer' },
                        { name: 'Chromium PDF Plugin', description: 'Portable Document Format', filename: 'mhjfbmdgcfjbbpaeojofohoefgiehjai' },
                        { name: 'Microsoft Edge PDF Plugin', description: 'Portable Document Format', filename: 'Microsoft Edge PDF Plugin' },
                        { name: 'WebKit built-in PDF', description: 'Portable Document Format', filename: 'WebKit built-in PDF' },
                        { name: 'Chrome PDF Viewer', description: 'Portable Document Format', filename: 'Chrome PDF Viewer' }
                    ],
                });

                Object.defineProperty(navigator, 'languages', {
                    get: () => ['en-US', 'en', 'es'],
                });

                // Mock hardware concurrency
                Object.defineProperty(navigator, 'hardwareConcurrency', {
                    get: () => 8,
                });

                // Mock device memory
                Object.defineProperty(navigator, 'deviceMemory', {
                    get: () => 8,
                });

                // Mock screen properties
                Object.defineProperty(screen, 'availHeight', {
                    get: () => 1040,
                });

                Object.defineProperty(screen, 'availWidth', {
                    get: () => 1920,
                });

                Object.defineProperty(screen, 'height', {
                    get: () => 1080,
                });

                Object.defineProperty(screen, 'width', {
                    get: () => 1920,
                });

                // Mock permissions
                const originalQuery = window.navigator.permissions.query;
                window.navigator.permissions.query = (parameters) => (
                    parameters.name === 'notifications' ?
                        Promise.resolve({ state: Notification.permission }) :
                        originalQuery(parameters)
                );

                // Override chrome runtime detection
                Object.defineProperty(window, 'chrome', {
                    get: () => ({
                        runtime: {},
                        loadTimes: () => ({}),
                        csi: () => ({}),
                        app: {}
                    }),
                });

                // Mock iframe detection
                Object.defineProperty(window, 'top', {
                    get: () => window,
                });

                // Remove automation indicators from window
                delete window.callPhantom;
                delete window._phantom;
                delete window.__nightmare;
                delete window.__selenium_evaluate;
                delete window.__webdriver_evaluate;
                delete window.__selenium_unwrapped;
                delete window.__fxdriver_evaluate;
                delete window.__driver_unwrapped;
                delete window.__webdriver_unwrapped;
                delete window.__fxdriver_unwrapped;
                delete window._Selenium_IDE_Recorder;
                delete window.__webdriver_script_function;
            });

            // Set up request/response interception
            this.setupInterception();

            // Visit homepage with stealth techniques
            console.error('🏠 Visiting OnlyFans homepage with Cloudflare bypass...');
            console.error(`🤖 Using User-Agent: ${randomUserAgent}`);

            try {
                await this.page.goto('https://onlyfans.com', {
                    waitUntil: 'domcontentloaded',
                    timeout: 45000
                });

                // Wait for potential Cloudflare challenge
                console.error('⏳ Waiting for Cloudflare challenge resolution...');
                await this.page.waitForTimeout(5000);

                // Check if we're still on a challenge page
                const currentUrl = this.page.url();
                const pageTitle = await this.page.title();

                if (pageTitle.toLowerCase().includes('cloudflare') ||
                    pageTitle.toLowerCase().includes('challenge') ||
                    currentUrl.includes('challenge.cloudflare.com')) {
                    console.error('🚫 Cloudflare challenge detected, waiting longer...');

                    // Try to solve Cloudflare challenge
                    await this.solveCloudflareChallenge();
                }

            } catch (navigationError) {
                console.error('⚠️ Navigation failed, but continuing with session:', navigationError.message);
            }

            // Add session cookie for public profile access
            const sessionCookie = process.env.ONLYFANS_SESSION_COOKIE;
            if (sessionCookie) {
                await this.page.context().addCookies([{
                    name: 'session',
                    value: sessionCookie,
                    domain: 'onlyfans.com',
                    path: '/',
                    httpOnly: true,
                    secure: true
                }]);
                console.error('🍪 Added session cookie for public profile access');
            } else {
                console.error('⚠️ No session cookie provided - using direct access');
            }

            // Add random delay to simulate human behavior
            const initialDelay = Math.random() * 3000 + 2000; // 2-5 seconds
            console.error(`⏳ Initial delay: ${Math.round(initialDelay)}ms`);
            try {
                await this.page.waitForTimeout(initialDelay);
            } catch (timeoutError) {
                console.error('⚠️ Timeout during initial delay, but continuing:', timeoutError.message);
            }

            // Check for Cloudflare or bot detection
            try {
                const pageTitle = await this.page.title();
                console.error(`📄 Page title: ${pageTitle}`);

                if (pageTitle.toLowerCase().includes('cloudflare') ||
                    pageTitle.toLowerCase().includes('blocked') ||
                    pageTitle.toLowerCase().includes('captcha')) {
                    console.error("🚫 Detected Cloudflare or bot protection");
                    throw new Error("Cloudflare protection detected");
                }
            } catch (titleError) {
                console.error('⚠️ Could not get page title:', titleError.message);
            }

            // Wait for content to load with human-like timing
            const contentDelay = Math.random() * 4000 + 3000; // 3-7 seconds
            console.error(`⏳ Content loading delay: ${Math.round(contentDelay)}ms`);
            try {
                await this.page.waitForTimeout(contentDelay);
            } catch (contentTimeoutError) {
                console.error('⚠️ Timeout during content delay, but continuing:', contentTimeoutError.message);
            }

            this.isInitialized = true;
            return true;
        } catch (error) {
            console.error('❌ Initialization failed:', error.message);
            return false;
        }
    }

    async setupAdvancedInterception() {
        // Intercept and modify requests to bypass Cloudflare
        await this.page.route('**/*', async route => {
            const request = route.request();

            // Skip certain requests that might trigger challenges
            if (request.url().includes('google-analytics') ||
                request.url().includes('googletagmanager') ||
                request.url().includes('facebook.com') ||
                request.url().includes('doubleclick') ||
                request.url().includes('googlesyndication')) {
                await route.abort();
                return;
            }

            // Add realistic headers to all requests
            const headers = {
                ...request.headers(),
                'Accept': request.resourceType() === 'document' ?
                    'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7' :
                    request.headers()['accept'] || '*/*',
                'Accept-Language': 'en-US,en;q=0.9',
                'Accept-Encoding': 'gzip, deflate, br',
                'Cache-Control': 'max-age=0',
                'Sec-Ch-Ua': '"Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"',
                'Sec-Ch-Ua-Mobile': '?0',
                'Sec-Ch-Ua-Platform': '"Linux"',
                'Sec-Fetch-Dest': request.resourceType() === 'document' ? 'document' : 'empty',
                'Sec-Fetch-Mode': request.resourceType() === 'document' ? 'navigate' : 'cors',
                'Sec-Fetch-Site': request.resourceType() === 'document' ? 'none' : 'same-origin',
                'DNT': '1',
            };

            await route.continue({ headers });
        });

        // Intercept responses to capture API data
        this.page.on('response', async response => {
            const url = response.url();
            const status = response.status();

            try {
                // Capture OnlyFans API responses
                if (url.includes('/api2/') && status === 200) {
                    const contentType = response.headers()['content-type'] || '';
                    if (contentType.includes('application/json')) {
                        const text = await response.text();
                        if (this.capturedApiData) {
                            this.capturedApiData[url] = {
                                status,
                                data: JSON.parse(text),
                                timestamp: Date.now()
                            };
                        }
                    }
                }
            } catch (error) {
                // Ignore response processing errors
            }
        });

        this.capturedApiData = {};
    }

    async solveCloudflareChallenge() {
        console.error('🔧 Attempting to solve Cloudflare challenge...');

        try {
            // Wait for challenge elements to appear
            await this.page.waitForTimeout(3000);

            // Look for common Cloudflare challenge elements
            const challengeSelectors = [
                'input[type="checkbox"][name="cf-challenge-running"]',
                '.cf-challenge-running',
                'input[name="cf-browser-verification"]',
                '[data-ray]',
                '.challenge-form'
            ];

            for (const selector of challengeSelectors) {
                try {
                    await this.page.waitForSelector(selector, { timeout: 5000 });
                    console.error(`✅ Found Cloudflare challenge element: ${selector}`);

                    // If it's a checkbox, try to click it
                    if (selector.includes('checkbox')) {
                        await this.page.click(selector);
                        console.error('☑️ Clicked Cloudflare checkbox');
                    }

                    // Wait for challenge completion
                    await this.page.waitForTimeout(10000);
                    break;
                } catch (e) {
                    // Element not found, continue to next selector
                }
            }

            // Check if challenge is resolved
            const currentUrl = this.page.url();
            const pageTitle = await this.page.title();

            if (!pageTitle.toLowerCase().includes('cloudflare') &&
                !currentUrl.includes('challenge.cloudflare.com')) {
                console.error('✅ Cloudflare challenge resolved!');
            } else {
                console.error('⚠️ Cloudflare challenge may still be active');
            }

        } catch (error) {
            console.error('❌ Cloudflare challenge solving failed:', error.message);
        }
    }

    setupInterception() {
        this.capturedApiData = {};

        this.page.on('request', request => {
            if (request.url().includes('onlyfans.com/api')) {
                console.error(`📡 API Request: ${request.method()} ${request.url()}`);
            }
        });

        this.page.on('response', async response => {
            if (response.url().includes('onlyfans.com/api')) {
                console.error(`📨 API Response: ${response.status()} ${response.url()}`);

                if (response.ok() && response.url().includes('onlyfans.com/api')) {
                    try {
                        const data = await response.json();
                        this.capturedApiData[response.url()] = data;
                        console.error(`💾 Captured API data from: ${response.url()}`);
                    } catch (error) {
                        console.error(`❌ Failed to capture API data from: ${response.url()}`);
                    }
                }
            }
        });
    }

    async scrapeProfiles(usernames) {
        if (!Array.isArray(usernames)) {
            usernames = [usernames];
        }

        const results = {};

        console.error(`🚀 Starting batch scraping of ${usernames.length} profiles...`);

        for (let i = 0; i < usernames.length; i++) {
            const username = usernames[i];
            console.error(`📊 Scraping profile ${i + 1}/${usernames.length}: ${username}`);

            try {
                const profileData = await this.scrapeSingleProfile(username);

                // Add rate limiting between profiles to avoid being blocked
                if (i < usernames.length - 1) {
                    console.error(`⏳ Waiting 2 seconds before next profile...`);
                    await this.page.waitForTimeout(2000);
                }

                results[username] = profileData;

            } catch (error) {
                console.error(`❌ Failed to scrape ${username}:`, error.message);
                results[username] = this.buildEmptyResult(username, error.message);
            }
        }

        return results;
    }

    async scrapeSingleProfile(username) {
        try {
            console.error(`🔍 Scraping profile: ${username}`);

            const profileUrl = `https://onlyfans.com/${username}`;
            console.error(`👤 Navigating to: ${profileUrl}`);

            try {
                await this.page.goto(profileUrl, {
                    waitUntil: 'domcontentloaded',
                    timeout: 15000
                });
            } catch (navigationError) {
                console.error(`⚠️ Navigation failed for ${username}:`, navigationError.message);
                // Instead of throwing, return an error result
                return {
                    username: username,
                    name: null,
                    bio: null,
                    likes: 0,
                    followers: 0,
                    posts: 0,
                    verified: false,
                    is_public: true,
                    is_private: false,
                    error: `Navigation failed: ${navigationError.message}`,
                    scraped_at: new Date().toISOString(),
                    method: 'batch_browser_automation'
                };
            }

            // Wait for page to load
            try {
                await this.page.waitForTimeout(3000);
            } catch (timeoutError) {
                console.error(`⚠️ Timeout waiting for page load for ${username}:`, timeoutError.message);
                // Continue anyway
            }

            // Extract profile data
            let profileData;
            try {
                profileData = await this.page.evaluate(() => {
                const data = {
                    username: window.location.pathname.replace('/', ''),
                    name: null,
                    bio: null,
                    likes: 0,
                    followers: 0,
                    posts: 0,
                    verified: false,
                    is_public: true,
                    is_private: false
                };

                // Check if profile is private
                const privateIndicators = [
                    'Subscribe to see content',
                    'This profile is private',
                    'Subscribe to view',
                    'Content locked',
                    'Premium content'
                ];

                const pageText = document.body.textContent.toLowerCase();
                for (const indicator of privateIndicators) {
                    if (pageText.includes(indicator.toLowerCase())) {
                        data.is_private = true;
                        data.is_public = false;
                        break;
                    }
                }

                // Extract name
                const nameSelectors = [
                    'h1[data-testid="profile-name"]',
                    'h1.profile-name',
                    '.profile-header h1',
                    'h1',
                    '.username',
                    '.profile-username',
                    '[data-testid="username"]',
                    '.profile-title',
                    '.user-name'
                ];

                for (const selector of nameSelectors) {
                    const element = document.querySelector(selector);
                    if (element && element.textContent.trim()) {
                        data.name = element.textContent.trim();
                        break;
                    }
                }

                // Extract bio
                const bioSelectors = [
                    '[data-testid="profile-bio"]',
                    '.profile-bio',
                    '.bio',
                    '.profile-description',
                    '.description',
                    '.about',
                    '.profile-about',
                    '.user-bio'
                ];

                for (const selector of bioSelectors) {
                    const element = document.querySelector(selector);
                    if (element && element.textContent.trim()) {
                        data.bio = element.textContent.trim();
                        break;
                    }
                }

                // Helper function to parse numbers
                function parseNumberWithSuffix(str) {
                    if (!str) return 0;
                    str = str.replace(/[,\s]/g, '');

                    if (str.toLowerCase().includes('k')) {
                        const num = parseFloat(str.replace(/k/gi, ''));
                        return Math.round(num * 1000);
                    }
                    if (str.toLowerCase().includes('m')) {
                        const num = parseFloat(str.replace(/m/gi, ''));
                        return Math.round(num * 1000000);
                    }
                    if (str.toLowerCase().includes('b')) {
                        const num = parseFloat(str.replace(/b/gi, ''));
                        return Math.round(num * 1000000000);
                    }
                    return parseInt(str) || 0;
                }

                // Extract stats using regex patterns
                const likesPatterns = [
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:likes?|me gusta)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:total likes?)/i,
                    /likes?[:\s]*(\d+(?:\.\d+)?[kmb]?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*❤️/i,
                    /❤️\s*(\d+(?:\.\d+)?[kmb]?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)(?=\s*(?:likes?|❤️|heart))/i
                ];

                for (const pattern of likesPatterns) {
                    const match = pageText.match(pattern);
                    if (match) {
                        data.likes = parseNumberWithSuffix(match[1]);
                        break;
                    }
                }

                const followersPatterns = [
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:followers?|seguidores|fans?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:total followers?|total fans?)/i,
                    /(?:followers?|fans?)[:\s]*(\d+(?:\.\d+)?[kmb]?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*👥/i,
                    /👥\s*(\d+(?:\.\d+)?[kmb]?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)(?=\s*(?:followers?|fans?|👥))/i
                ];

                for (const pattern of followersPatterns) {
                    const match = pageText.match(pattern);
                    if (match) {
                        data.followers = parseNumberWithSuffix(match[1]);
                        break;
                    }
                }

                const postsPatterns = [
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:posts?|publicaciones)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:total posts?)/i,
                    /posts?[:\s]*(\d+(?:\.\d+)?[kmb]?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*📝/i,
                    /📝\s*(\d+(?:\.\d+)?[kmb]?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)(?=\s*(?:posts?|📝|media))/i
                ];

                for (const pattern of postsPatterns) {
                    const match = pageText.match(pattern);
                    if (match) {
                        data.posts = parseNumberWithSuffix(match[1]);
                        break;
                    }
                }

                // Check if verified
                const verifiedSelectors = [
                    '.verified',
                    '.checkmark',
                    '[data-testid="verified"]',
                    '.icon-verified',
                    '.verified-badge',
                    '.verification-badge'
                ];

                for (const selector of verifiedSelectors) {
                    if (document.querySelector(selector)) {
                        data.verified = true;
                        break;
                    }
                }

                // Extract metadata
                const metaTitle = document.querySelector('title');
                if (metaTitle) {
                    data.page_title = metaTitle.textContent.trim();
                }

                const metaDescription = document.querySelector('meta[name="description"]');
                if (metaDescription) {
                    data.meta_description = metaDescription.getAttribute('content');
                }

                return data;
                });
            } catch (evaluationError) {
                console.error(`⚠️ Page evaluation failed for ${username}:`, evaluationError.message);
                profileData = {
                    username: username,
                    name: null,
                    bio: null,
                    likes: 0,
                    followers: 0,
                    posts: 0,
                    verified: false,
                    is_public: true,
                    is_private: false,
                    error: `Page evaluation failed: ${evaluationError.message}`,
                    scraped_at: new Date().toISOString(),
                    method: 'batch_browser_automation'
                };
            }

            // Try to get additional data from captured API responses
            const capturedData = this.extractFromCapturedApiData(username);

            // Merge data
            const finalData = {
                ...profileData,
                ...capturedData,
                scraped_at: new Date().toISOString(),
                method: 'batch_browser_automation'
            };

            return finalData;

        } catch (error) {
            console.error('❌ Profile scraping failed:', error.message);
            return this.buildEmptyResult(username, error.message);
        }
    }

    extractFromCapturedApiData(username) {
        const result = {};

        // Helper function to parse numbers
        function parseApiNumber(value) {
            if (!value) return 0;
            const str = String(value);

            if (str.toLowerCase().includes('k')) {
                const num = parseFloat(str.replace(/k/gi, ''));
                return Math.round(num * 1000);
            }
            if (str.toLowerCase().includes('m')) {
                const num = parseFloat(str.replace(/m/gi, ''));
                return Math.round(num * 1000000);
            }
            if (str.toLowerCase().includes('b')) {
                const num = parseFloat(str.replace(/b/gi, ''));
                return Math.round(num * 1000000000);
            }
            return parseInt(str) || 0;
        }

        // Look through captured API data
        for (const [url, data] of Object.entries(this.capturedApiData)) {
            if (data && typeof data === 'object') {
                let userData = null;

                if (data.user) {
                    userData = data.user;
                } else if (data.data) {
                    userData = data.data;
                } else if (data.list && Array.isArray(data.list) && data.list.length > 0) {
                    if (data.list[0].author) {
                        userData = data.list[0].author;
                    }
                } else {
                    userData = data;
                }

                if (userData) {
                    if (userData.name && !result.name) result.name = userData.name;
                    if (userData.username && !result.name) result.name = userData.username;
                    if (userData.about && !result.bio) result.bio = userData.about;
                    if (userData.bio && !result.bio) result.bio = userData.bio;

                    // Parse numbers from various field names
                    const likesFields = ['likesCount', 'totalLikes', 'likes', 'favoritedCount', 'favoritesCount'];
                    for (const field of likesFields) {
                        if (userData[field] !== undefined && userData[field] !== null && !result.likes) {
                            result.likes = parseApiNumber(userData[field]);
                            break;
                        }
                    }

                    const followersFields = ['subscribersCount', 'followersCount', 'followers', 'fans'];
                    for (const field of followersFields) {
                        if (userData[field] !== undefined && userData[field] !== null && !result.followers) {
                            result.followers = parseApiNumber(userData[field]);
                            break;
                        }
                    }

                    const postsFields = ['postsCount', 'totalPosts', 'posts', 'mediasCount'];
                    for (const field of postsFields) {
                        if (userData[field] !== undefined && userData[field] !== null && !result.posts) {
                            result.posts = parseApiNumber(userData[field]);
                            break;
                        }
                    }

                    if (userData.verified !== undefined && result.verified === undefined) {
                        result.verified = userData.verified;
                    }
                }
            }
        }

        return result;
    }

    buildEmptyResult(username, error = null) {
        return {
            username: username,
            name: null,
            bio: null,
            likes: 0,
            followers: 0,
            posts: 0,
            verified: false,
            error: error,
            scraped_at: new Date().toISOString(),
            method: 'batch_browser_automation'
        };
    }

    async close() {
        try {
            if (this.page) {
                await this.page.close();
            }
            if (this.context) {
                await this.context.close();
            }
            if (this.browser) {
                await this.browser.close();
            }
        } catch (error) {
            console.error('❌ Error closing browser:', error.message);
        }
    }
}

// Main execution function
async function main() {
    const scraper = new BatchOnlyFansScraper();

    try {
        // Initialize scraper
        const initialized = await scraper.initialize();
        if (!initialized) {
            throw new Error('Failed to initialize scraper');
        }

        // Get usernames from command line arguments
        const usernames = process.argv.slice(2);

        if (usernames.length === 0) {
            console.error('❌ No usernames provided');
            console.error('Usage: node playwright-batch-scraper.js username1 username2 username3 ...');
            process.exit(1);
        }

        console.error(`🚀 Starting batch scraping of ${usernames.length} profiles: ${usernames.join(', ')}`);

        // Scrape all profiles
        const results = await scraper.scrapeProfiles(usernames);

        // Check if called from Laravel job by environment variable
        const isJobMode = process.env.LARAVEL_JOB_MODE === '1';

        if (isJobMode) {
            // Job mode: output only JSON to stdout
            process.stdout.write(JSON.stringify(results, null, 2));
        } else {
            // Interactive mode: output with debug info
            console.error('\n🎉 Scraping completed!');
            console.error(`📊 Results for ${Object.keys(results).length} profiles:`);
            console.log(JSON.stringify(results, null, 2));
        }

    } catch (error) {
        console.error('❌ Main execution failed:', error.message);
        process.exit(1);
    } finally {
        await scraper.close();
    }
}

// Run if called directly
if (require.main === module) {
    main().catch(console.error);
}

module.exports = BatchOnlyFansScraper;
