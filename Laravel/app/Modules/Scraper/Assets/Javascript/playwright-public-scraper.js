const { chromium } = require('playwright');

class OnlyFansPublicScraper {
    constructor() {
        this.browser = null;
        this.context = null;
        this.page = null;
    }

    async initialize() {
        try {
            console.error('🎭 Initializing OnlyFans Public Scraper...');

            // Launch browser with realistic settings
            this.browser = await chromium.launch({
                headless: true, // Set to false for debugging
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
                    '--user-agent=Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36'
                ]
            });

            this.context = await this.browser.newContext({
                viewport: { width: 1920, height: 1080 },
                userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36',
                locale: 'en-US',
                timezoneId: 'America/New_York',
                extraHTTPHeaders: {
                    'Accept-Language': 'en-US,en;q=0.9',
                    'Accept-Encoding': 'gzip, deflate, br',
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache',
                    'Sec-Ch-Ua': '"Chromium";v="140", "Not=A?Brand";v="24", "Google Chrome";v="140"',
                    'Sec-Ch-Ua-Mobile': '?0',
                    'Sec-Ch-Ua-Platform': '"Windows"',
                    'Sec-Fetch-Dest': 'document',
                    'Sec-Fetch-Mode': 'navigate',
                    'Sec-Fetch-Site': 'none',
                    'Sec-Fetch-User': '?1',
                    'Upgrade-Insecure-Requests': '1',
                    'DNT': '1'
                }
            });

            this.page = await this.context.newPage();

            // Set up request/response interception
            this.setupInterception();

            return true;
        } catch (error) {
            console.error('❌ Initialization failed:', error.message);
            return false;
        }
    }

    setupInterception() {
        this.capturedApiData = {};

        this.page.on('request', request => {
            // Log important requests
            if (request.url().includes('onlyfans.com/api')) {
                console.error(`📡 API Request: ${request.method()} ${request.url()}`);
            }
        });

        this.page.on('response', async response => {
            // Log important responses
            if (response.url().includes('onlyfans.com/api')) {
                console.error(`📨 API Response: ${response.status()} ${response.url()}`);

                // Capture successful API responses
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

    async scrapeProfile(username) {
        try {
            console.error(`🔍 Scraping public profile: ${username}`);

            // First, visit homepage to get cookies
            console.error('🏠 Visiting OnlyFans homepage...');
            await this.page.goto('https://onlyfans.com', {
                waitUntil: 'networkidle',
                timeout: 30000
            });

            // Wait a bit for any dynamic content
            await this.page.waitForTimeout(3000);

            // Now try to access the profile
            const profileUrl = `https://onlyfans.com/${username}`;
            console.error(`👤 Navigating to profile: ${profileUrl}`);

            await this.page.goto(profileUrl, {
                waitUntil: 'networkidle',
                timeout: 30000
            });

            // Wait for page to load
            await this.page.waitForTimeout(5000);

            // Extract usernames by scrolling and collecting all @username mentions
            console.error('🔍 Starting username discovery with scrolling...');
            let discoveredUsernames = [];
            try {
                discoveredUsernames = await this.discoverUsernamesOnPage(20); // 20 seconds of scrolling
                console.error(`✅ Discovered ${discoveredUsernames.length} usernames: ${discoveredUsernames.slice(0, 10).join(', ')}${discoveredUsernames.length > 10 ? '...' : ''}`);
            } catch (error) {
                console.error('❌ Username discovery failed:', error.message);
                console.error('Continuing with profile scraping without discovered usernames...');
                discoveredUsernames = [];
            }

            // Extract profile data from the page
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

                // Check if profile is private or requires subscription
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

                // Try to extract name from various selectors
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

                // Try to extract bio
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

                // Helper function to parse numbers with K/M suffixes
                function parseNumberWithSuffix(str) {
                    if (!str) return 0;

                    // Remove commas and spaces
                    str = str.replace(/[,\s]/g, '');

                    // Handle K suffix (thousands)
                    if (str.toLowerCase().includes('k')) {
                        const num = parseFloat(str.replace(/k/gi, ''));
                        return Math.round(num * 1000);
                    }

                    // Handle M suffix (millions)
                    if (str.toLowerCase().includes('m')) {
                        const num = parseFloat(str.replace(/m/gi, ''));
                        return Math.round(num * 1000000);
                    }

                    // Handle B suffix (billions)
                    if (str.toLowerCase().includes('b')) {
                        const num = parseFloat(str.replace(/b/gi, ''));
                        return Math.round(num * 1000000000);
                    }

                    // Regular number
                    return parseInt(str) || 0;
                }

                // Debug: Log some page content to see what we're working with
                console.error('🔍 Page content sample:', pageText.substring(0, 1000));

                // Try to extract stats from the page content
                // Look for likes with K/M suffixes - more comprehensive patterns
                const likesPatterns = [
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:likes?|me gusta)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:total likes?)/i,
                    /likes?[:\s]*(\d+(?:\.\d+)?[kmb]?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*❤️/i,
                    /❤️\s*(\d+(?:\.\d+)?[kmb]?)/i,
                    // More specific patterns for OnlyFans
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:likes?|liked)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:total likes?|total liked)/i,
                    // Look for any number with K/M that might be likes
                    /(\d+(?:\.\d+)?[kmb]?)(?=\s*(?:likes?|❤️|heart))/i
                ];

                for (const pattern of likesPatterns) {
                    const match = pageText.match(pattern);
                    if (match) {
                        console.error('✅ Found likes pattern:', match[0], '→', match[1]);
                        data.likes = parseNumberWithSuffix(match[1]);
                        break;
                    }
                }

                // Look for followers with K/M suffixes - more comprehensive patterns
                const followersPatterns = [
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:followers?|seguidores|fans?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:total followers?|total fans?)/i,
                    /(?:followers?|fans?)[:\s]*(\d+(?:\.\d+)?[kmb]?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*👥/i,
                    /👥\s*(\d+(?:\.\d+)?[kmb]?)/i,
                    // More specific patterns for OnlyFans
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:followers?|fans?|subscribers?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:total followers?|total fans?|total subscribers?)/i,
                    // Look for any number with K/M that might be followers
                    /(\d+(?:\.\d+)?[kmb]?)(?=\s*(?:followers?|fans?|👥))/i
                ];

                for (const pattern of followersPatterns) {
                    const match = pageText.match(pattern);
                    if (match) {
                        console.error('✅ Found followers pattern:', match[0], '→', match[1]);
                        data.followers = parseNumberWithSuffix(match[1]);
                        break;
                    }
                }

                // Look for posts count with K/M suffixes - more comprehensive patterns
                const postsPatterns = [
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:posts?|publicaciones)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:total posts?)/i,
                    /posts?[:\s]*(\d+(?:\.\d+)?[kmb]?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*📝/i,
                    /📝\s*(\d+(?:\.\d+)?[kmb]?)/i,
                    // More specific patterns for OnlyFans
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:posts?|media|photos?|videos?)/i,
                    /(\d+(?:\.\d+)?[kmb]?)\s*(?:total posts?|total media)/i,
                    // Look for any number with K/M that might be posts
                    /(\d+(?:\.\d+)?[kmb]?)(?=\s*(?:posts?|📝|media))/i
                ];

                for (const pattern of postsPatterns) {
                    const match = pageText.match(pattern);
                    if (match) {
                        console.error('✅ Found posts pattern:', match[0], '→', match[1]);
                        data.posts = parseNumberWithSuffix(match[1]);
                        break;
                    }
                }

                // If we still haven't found the numbers, try a more aggressive approach
                if (data.likes === 0 && data.followers === 0 && data.posts === 0) {
                    console.error('🔍 Trying aggressive number extraction...');

                    // Look for any numbers with K/M suffixes in the page
                    const allNumbersPattern = /(\d+(?:\.\d+)?[kmb]?)/gi;
                    const allMatches = pageText.match(allNumbersPattern);

                    if (allMatches) {
                        console.error('🔍 Found all numbers with K/M:', allMatches);

                        // Try to find the largest numbers (likely to be the stats)
                        const parsedNumbers = allMatches.map(match => ({
                            original: match,
                            parsed: parseNumberWithSuffix(match)
                        })).sort((a, b) => b.parsed - a.parsed);

                        console.error('🔍 Parsed numbers (sorted):', parsedNumbers);

                        // Assign the largest numbers to stats (heuristic)
                        if (parsedNumbers.length >= 3) {
                            data.followers = parsedNumbers[0].parsed; // Largest is usually followers
                            data.likes = parsedNumbers[1].parsed;    // Second largest is usually likes
                            data.posts = parsedNumbers[2].parsed;     // Third largest is usually posts
                        } else if (parsedNumbers.length >= 2) {
                            data.followers = parsedNumbers[0].parsed;
                            data.likes = parsedNumbers[1].parsed;
                        } else if (parsedNumbers.length >= 1) {
                            data.followers = parsedNumbers[0].parsed;
                        }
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

                // Try to extract additional metadata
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

            // Try to get additional data from API endpoints
            const apiData = await this.tryPublicApiEndpoints(username);

            // Try to extract data from captured API responses
            const capturedData = this.extractFromCapturedApiData(username);

            // Merge data (captured data takes priority)
            const finalData = {
                ...profileData,
                ...apiData,
                ...capturedData,
                scraped_at: new Date().toISOString(),
                method: 'public_browser_automation'
            };

            // Add discovered usernames to the result
            finalData.discovered_usernames = discoveredUsernames;

            return finalData;

        } catch (error) {
            console.error('❌ Profile scraping failed:', error.message);
            return {
                username: username,
                name: null,
                bio: null,
                likes: 0,
                followers: 0,
                posts: 0,
                verified: false,
                error: error.message,
                scraped_at: new Date().toISOString(),
                method: 'public_browser_automation',
                discovered_usernames: []
            };
        }
    }

    async tryPublicApiEndpoints(username) {
        try {
            console.error('🔗 Trying public API endpoints...');

            // Try different public API endpoints
            const endpoints = [
                `https://onlyfans.com/api2/v2/users/${username}`,
                `https://onlyfans.com/api2/v2/profile/${username}`,
                `https://onlyfans.com/api2/v2/users/${username}/posts`,
                `https://onlyfans.com/api2/v2/users/${username}/media`
            ];

            for (const endpoint of endpoints) {
                try {
                    console.error(`📡 Trying endpoint: ${endpoint}`);

                    const response = await this.page.request.get(endpoint);

                    if (response.ok()) {
                        const data = await response.json();
                        console.error(`✅ API endpoint successful: ${endpoint}`);
                        console.error('📊 API Response data:', JSON.stringify(data, null, 2));

                        // Extract relevant data from API response
                        if (data && typeof data === 'object') {
                            return this.parseApiResponse(data);
                        }
                    } else {
                        console.error(`❌ API endpoint failed: ${endpoint} - ${response.status()}`);
                    }
                } catch (error) {
                    console.error(`❌ API endpoint error: ${endpoint} - ${error.message}`);
                }
            }

            return {};
        } catch (error) {
            console.error('❌ API endpoints failed:', error.message);
            return {};
        }
    }

    parseApiResponse(data) {
        const result = {};

        console.error('🔍 Parsing API response structure...');

        // Helper function to parse numbers with K/M suffixes from API data
        function parseApiNumber(value) {
            if (!value) return 0;

            const str = String(value);

            // Handle K suffix (thousands)
            if (str.toLowerCase().includes('k')) {
                const num = parseFloat(str.replace(/k/gi, ''));
                return Math.round(num * 1000);
            }

            // Handle M suffix (millions)
            if (str.toLowerCase().includes('m')) {
                const num = parseFloat(str.replace(/m/gi, ''));
                return Math.round(num * 1000000);
            }

            // Handle B suffix (billions)
            if (str.toLowerCase().includes('b')) {
                const num = parseFloat(str.replace(/b/gi, ''));
                return Math.round(num * 1000000000);
            }

            // Regular number
            return parseInt(str) || 0;
        }

        // Try to extract user data from different response structures
        if (data.user) {
            const user = data.user;
            console.error('📊 Found user object:', user);
            result.name = user.name || user.username;
            result.bio = user.about || user.bio;
            result.likes = parseApiNumber(user.likesCount || user.totalLikes || user.likes);
            result.followers = parseApiNumber(user.subscribersCount || user.followersCount || user.followers || user.fans);
            result.posts = parseApiNumber(user.postsCount || user.totalPosts || user.posts);
            result.verified = user.verified || false;
        } else if (data.data) {
            const userData = data.data;
            console.error('📊 Found data object:', userData);
            result.name = userData.name || userData.username;
            result.bio = userData.about || userData.bio;
            result.likes = parseApiNumber(userData.likesCount || userData.totalLikes || userData.likes);
            result.followers = parseApiNumber(userData.subscribersCount || userData.followersCount || userData.followers || userData.fans);
            result.posts = parseApiNumber(userData.postsCount || userData.totalPosts || userData.posts);
            result.verified = userData.verified || false;
        } else if (data.list && Array.isArray(data.list) && data.list.length > 0) {
            // Posts endpoint - get user info from first post
            const firstPost = data.list[0];
            console.error('📊 Found posts list, first post:', firstPost);
            if (firstPost.author) {
                const author = firstPost.author;
                result.name = author.name || author.username;
                result.bio = author.about || author.bio;
                result.likes = parseApiNumber(author.likesCount || author.totalLikes || author.likes);
                result.followers = parseApiNumber(author.subscribersCount || author.followersCount || author.followers || author.fans);
                result.posts = parseApiNumber(author.postsCount || author.totalPosts || author.posts);
                result.verified = author.verified || false;
            }
        } else {
            // Try to find any user-like data in the response
            console.error('📊 Searching for user data in response...');
            const searchKeys = ['name', 'username', 'likes', 'followers', 'fans', 'posts', 'about', 'bio'];

            for (const key of searchKeys) {
                if (data[key] !== undefined) {
                    console.error(`📊 Found ${key}:`, data[key]);
                    if (key === 'likes') result.likes = parseApiNumber(data[key]);
                    if (key === 'followers' || key === 'fans') result.followers = parseApiNumber(data[key]);
                    if (key === 'posts') result.posts = parseApiNumber(data[key]);
                    if (key === 'name' || key === 'username') result.name = data[key];
                    if (key === 'about' || key === 'bio') result.bio = data[key];
                }
            }
        }

        console.error('📊 Parsed result:', result);
        return result;
    }

    async discoverUsernamesOnPage(scrollDurationSeconds = 20) {
        try {
            console.error(`🔍 Starting username discovery with ${scrollDurationSeconds} seconds of scrolling...`);

            const discoveredUsernames = new Set();
            const scrollDelay = 1000 + Math.random() * 1000; // 1-2 seconds delay
            const startTime = Date.now();
            const endTime = startTime + (scrollDurationSeconds * 1000);

            console.error(`📜 Scrolling for ${scrollDurationSeconds} seconds with ${Math.round(scrollDelay/1000 * 100) / 100}s delays...`);

            let scrollCount = 0;
            let lastUsernameCount = 0;

            while (Date.now() < endTime) {
                try {
                    // Check if page is still available
                    if (this.page.isClosed()) {
                        console.error('❌ Page was closed during scrolling, stopping discovery...');
                        break;
                    }

                    // Extract usernames from current page content
                    const pageUsernames = await this.page.evaluate(() => {
                        const found = new Set();

                        // Find all @username mentions in text content
                        const textContent = document.body ? document.body.textContent || '' : '';
                        if (textContent) {
                            const usernameRegex = /@([a-zA-Z0-9_]{3,30})/g;
                            let match;
                            while ((match = usernameRegex.exec(textContent)) !== null) {
                                const username = match[1].toLowerCase();
                                if (username.length >= 3 && username.length <= 30) {
                                    found.add(username);
                                }
                            }
                        }

                        // Find usernames in links and profile links
                        const linkSelectors = [
                            'a[href*="/"]',
                            'a[href*="onlyfans.com/"]',
                            'a[href*="onlyfans.com/u/"]',
                            '[data-testid*="profile-link"]',
                            '.profile-link',
                            '.username-link'
                        ];

                        for (const selector of linkSelectors) {
                            try {
                                const links = document.querySelectorAll(selector);
                                links.forEach(link => {
                                    const href = link.href || link.getAttribute('href') || '';
                                    const usernameMatch = href.match(/\/(?:u\/)?([a-zA-Z0-9_]{3,30})(?:\?|\/|$)/);
                                    if (usernameMatch && usernameMatch[1]) {
                                        const username = usernameMatch[1].toLowerCase();
                                        if (username.length >= 3 && username.length <= 30) {
                                            found.add(username);
                                        }
                                    }
                                });
                            } catch (e) {
                                // Ignore selector errors
                            }
                        }

                        return Array.from(found);
                    }).catch(error => {
                        console.error('❌ Error evaluating page for usernames:', error.message);
                        return [];
                    });

                    // Add found usernames to our set
                    pageUsernames.forEach(username => discoveredUsernames.add(username));

                    // Log progress every 5 scrolls
                    if (scrollCount % 5 === 0) {
                        const elapsed = Math.round((Date.now() - startTime) / 1000);
                        console.error(`📊 Scroll ${scrollCount + 1} (${elapsed}s) - Found ${pageUsernames.length} new, ${discoveredUsernames.size} total usernames`);
                    }

                    // Scroll down to load more content
                    await this.page.evaluate(() => {
                        window.scrollTo(0, document.body.scrollHeight);
                    }).catch(error => {
                        console.error('❌ Error scrolling page:', error.message);
                        return;
                    });

                    // Wait for content to load with shorter timeout to avoid page closure
                    try {
                        await this.page.waitForTimeout(Math.min(scrollDelay, 2000)); // Max 2 seconds
                    } catch (error) {
                        console.error('❌ Timeout during scroll wait:', error.message);
                        break;
                    }

                    scrollCount++;

                    // Break if we haven't found new usernames in the last few scrolls
                    if (scrollCount > 10 && discoveredUsernames.size === lastUsernameCount) {
                        console.error('🔄 No new usernames found in recent scrolls, finishing early...');
                        break;
                    }
                    lastUsernameCount = discoveredUsernames.size;

                } catch (error) {
                    console.error(`❌ Error during scroll ${scrollCount}:`, error.message);
                    break;
                }
            }

            const finalUsernames = Array.from(discoveredUsernames);
            const totalTime = Math.round((Date.now() - startTime) / 1000);

            console.error(`✅ Username discovery complete! Found ${finalUsernames.length} unique usernames in ${totalTime} seconds`);
            console.error(`📋 Sample discovered usernames: ${finalUsernames.slice(0, 15).join(', ')}${finalUsernames.length > 15 ? ' and ' + (finalUsernames.length - 15) + ' more' : ''}`);

            return finalUsernames;

        } catch (error) {
            console.error('❌ Error during username discovery:', error.message);
            return [];
        }
    }

    extractFromCapturedApiData(username) {
        const result = {};

        console.error('🔍 Extracting data from captured API responses...');
        console.error('📊 Captured API data keys:', Object.keys(this.capturedApiData));

        // Helper function to parse numbers with K/M suffixes from API data
        function parseApiNumber(value) {
            if (!value) return 0;

            const str = String(value);

            // Handle K suffix (thousands)
            if (str.toLowerCase().includes('k')) {
                const num = parseFloat(str.replace(/k/gi, ''));
                return Math.round(num * 1000);
            }

            // Handle M suffix (millions)
            if (str.toLowerCase().includes('m')) {
                const num = parseFloat(str.replace(/m/gi, ''));
                return Math.round(num * 1000000);
            }

            // Handle B suffix (billions)
            if (str.toLowerCase().includes('b')) {
                const num = parseFloat(str.replace(/b/gi, ''));
                return Math.round(num * 1000000000);
            }

            // Regular number
            return parseInt(str) || 0;
        }

        // Look through all captured API data
        for (const [url, data] of Object.entries(this.capturedApiData)) {
            console.error(`🔍 Processing captured data from: ${url}`);

            if (data && typeof data === 'object') {
                // Try to extract user data from different structures
                let userData = null;

                if (data.user) {
                    userData = data.user;
                } else if (data.data) {
                    userData = data.data;
                } else if (data.list && Array.isArray(data.list) && data.list.length > 0) {
                    // Posts endpoint - get user info from first post
                    if (data.list[0].author) {
                        userData = data.list[0].author;
                    }
                } else {
                    userData = data;
                }

                if (userData) {
                    console.error('📊 Found user data:', userData);

                    // Extract data with proper number parsing
                    if (userData.name && !result.name) result.name = userData.name;
                    if (userData.username && !result.name) result.name = userData.username;
                    if (userData.about && !result.bio) result.bio = userData.about;
                    if (userData.bio && !result.bio) result.bio = userData.bio;

                    // Parse numbers with K/M suffixes - check all possible field names
                    const likesFields = ['likesCount', 'totalLikes', 'likes', 'favoritedCount', 'favoritesCount'];
                    for (const field of likesFields) {
                        if (userData[field] !== undefined && userData[field] !== null) {
                            result.likes = parseApiNumber(userData[field]);
                            console.error(`✅ Found likes in field '${field}': ${userData[field]} → ${result.likes}`);
                            break;
                        }
                    }

                    const followersFields = ['subscribersCount', 'followersCount', 'followers', 'fans'];
                    for (const field of followersFields) {
                        if (userData[field] !== undefined && userData[field] !== null) {
                            result.followers = parseApiNumber(userData[field]);
                            console.error(`✅ Found followers in field '${field}': ${userData[field]} → ${result.followers}`);
                            break;
                        }
                    }

                    const postsFields = ['postsCount', 'totalPosts', 'posts', 'mediasCount'];
                    for (const field of postsFields) {
                        if (userData[field] !== undefined && userData[field] !== null) {
                            result.posts = parseApiNumber(userData[field]);
                            console.error(`✅ Found posts in field '${field}': ${userData[field]} → ${result.posts}`);
                            break;
                        }
                    }

                    if (userData.verified !== undefined) result.verified = userData.verified;
                }
            }
        }

        console.error('📊 Extracted result from captured data:', result);
        return result;
    }

    async getSessionData() {
        try {
            const cookies = await this.context.cookies();
            const cookieObject = {};

            cookies.forEach(cookie => {
                cookieObject[cookie.name] = cookie.value;
            });

            return {
                cookies: cookieObject,
                userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36',
                timestamp: new Date().toISOString()
            };
        } catch (error) {
            console.error('❌ Failed to get session data:', error.message);
            return null;
        }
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
    const scraper = new OnlyFansPublicScraper();

    try {
        // Initialize scraper
        const initialized = await scraper.initialize();
        if (!initialized) {
            throw new Error('Failed to initialize scraper');
        }

        // Get username from command line arguments
        const username = process.argv[2] || 'oftv';

        // Scrape profile
        const result = await scraper.scrapeProfile(username);

        // Output result
        console.log(JSON.stringify(result, null, 2));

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

module.exports = OnlyFansPublicScraper;
