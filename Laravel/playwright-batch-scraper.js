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

            // Launch browser with comprehensive anti-bot measures
            this.browser = await chromium.launch({
                headless: true,
                args: [
                    '--no-sandbox',
                    '--disable-setuid-sandbox',
                    '--disable-dev-shm-usage',
                    '--disable-accelerated-2d-canvas',
                    '--no-first-run',
                    '--no-zygote',
                    '--disable-gpu',
                    '--disable-web-security',
                    '--disable-features=VizDisplayCompositor',
                    '--disable-blink-features=AutomationControlled',
                    '--disable-extensions',
                    '--disable-plugins',
                    '--disable-default-apps',
                    '--disable-background-timer-throttling',
                    '--disable-backgrounding-occluded-windows',
                    '--disable-renderer-backgrounding',
                    '--disable-field-trial-config',
                    '--disable-back-forward-cache',
                    '--disable-hang-monitor',
                    '--disable-ipc-flooding-protection',
                    '--disable-popup-blocking',
                    '--disable-prompt-on-repost',
                    '--disable-component-update',
                    '--disable-domain-reliability',
                    '--disable-client-side-phishing-detection',
                    '--disable-background-networking',
                    '--no-default-browser-check',
                    '--no-first-run',
                    '--mute-audio',
                    '--disable-sync',
                    '--disable-translate',
                    '--hide-scrollbars',
                    '--metrics-recording-only',
                    '--no-crash-upload',
                    '--disable-logging',
                    '--disable-login-animations',
                    '--disable-notifications',
                    '--disable-permissions-api',
                    '--disable-session-crashed-bubble',
                    '--disable-infobars'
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

            // Remove automation indicators
            await this.page.addInitScript(() => {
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

            // Set up request/response interception
            this.setupInterception();

            // Visit homepage once to establish session with anti-bot measures
            console.error('🏠 Visiting OnlyFans homepage to establish session...');
            console.error(`🤖 Using User-Agent: ${randomUserAgent}`);

            await this.page.goto('https://onlyfans.com', {
                waitUntil: 'domcontentloaded',
                timeout: 30000
            });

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
            await this.page.waitForTimeout(initialDelay);

            // Check for Cloudflare or bot detection
            const pageTitle = await this.page.title();
            console.error(`📄 Page title: ${pageTitle}`);

            if (pageTitle.toLowerCase().includes('cloudflare') ||
                pageTitle.toLowerCase().includes('blocked') ||
                pageTitle.toLowerCase().includes('captcha')) {
                console.error("🚫 Detected Cloudflare or bot protection");
                throw new Error("Cloudflare protection detected");
            }

            // Wait for content to load with human-like timing
            const contentDelay = Math.random() * 4000 + 3000; // 3-7 seconds
            console.error(`⏳ Content loading delay: ${Math.round(contentDelay)}ms`);
            await this.page.waitForTimeout(contentDelay);

            this.isInitialized = true;
            return true;
        } catch (error) {
            console.error('❌ Initialization failed:', error.message);
            return false;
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

            await this.page.goto(profileUrl, {
                waitUntil: 'networkidle',
                timeout: 30000
            });

            // Wait for page to load
            await this.page.waitForTimeout(5000);

            // Extract profile data
            const profileData = await this.page.evaluate(() => {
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

        // Output results as JSON
        console.log(JSON.stringify(results, null, 2));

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
