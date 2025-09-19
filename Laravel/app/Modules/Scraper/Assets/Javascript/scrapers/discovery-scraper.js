/**
 * OnlyFans Profile Discovery Scraper
 * Discovers new profiles by scraping various sources
 */

const {
    createBrowser,
    createContext,
    createPage,
    navigateWithRetry,
    waitForElement,
    extractText,
    extractAttribute,
    cleanup
} = require('../core/browser-utils');

class OnlyFansDiscoveryScraper {
    constructor() {
        this.browser = null;
        this.context = null;
        this.page = null;
        this.discoveredProfiles = new Set();
    }

    /**
     * Initialize the scraper
     */
    async initialize() {
        try {
            console.log('🔍 Initializing OnlyFans Discovery Scraper...');
            this.browser = await createBrowser();
            this.context = await createContext(this.browser);
            this.page = await createPage(this.context);
            console.log('✅ Discovery scraper initialized successfully');
        } catch (error) {
            console.error('❌ Failed to initialize discovery scraper:', error.message);
            throw error;
        }
    }

    /**
     * Discover profiles from various sources
     */
    async discoverProfiles(targetCount = 10) {
        if (!this.page) {
            throw new Error('Scraper not initialized. Call initialize() first.');
        }

        console.log(`🎯 Starting profile discovery for ${targetCount} profiles...`);

        const discoveredUsernames = [];

        try {
            // Strategy 1: Scrape from main pages and explore links
            const mainPageProfiles = await this.scrapeMainPages();
            discoveredUsernames.push(...mainPageProfiles);

            // Strategy 2: Follow profile links from discovered profiles
            if (discoveredUsernames.length < targetCount) {
                const linkedProfiles = await this.scrapeLinkedProfiles(discoveredUsernames, targetCount);
                discoveredUsernames.push(...linkedProfiles);
            }

            // Strategy 3: Search for trending/popular profiles
            if (discoveredUsernames.length < targetCount) {
                const trendingProfiles = await this.scrapeTrendingProfiles(targetCount - discoveredUsernames.length);
                discoveredUsernames.push(...trendingProfiles);
            }

            // Remove duplicates and limit to target count
            const uniqueUsernames = [...new Set(discoveredUsernames)].slice(0, targetCount);

            console.log(`✅ Discovered ${uniqueUsernames.length} unique profiles`);
            return uniqueUsernames;

        } catch (error) {
            console.error('❌ Profile discovery failed:', error.message);
            return [];
        }
    }

    /**
     * Scrape profiles from main OnlyFans pages
     */
    async scrapeMainPages() {
        const usernames = [];
        const pages = [
            'https://onlyfans.com/browse',
            'https://onlyfans.com/discover',
            'https://onlyfans.com/explore'
        ];

        for (const url of pages) {
            try {
                console.log(`🌐 Scraping main page: ${url}`);
                await navigateWithRetry(this.page, url);
                await this.page.waitForTimeout(3000);

                // Extract profile links from the page
                const pageUsernames = await this.extractProfileLinks();
                usernames.push(...pageUsernames);

                console.log(`📊 Found ${pageUsernames.length} profiles on ${url}`);

            } catch (error) {
                console.log(`⚠️  Failed to scrape ${url}: ${error.message}`);
            }
        }

        return usernames;
    }

    /**
     * Scrape linked profiles from discovered profiles
     */
    async scrapeLinkedProfiles(existingUsernames, targetCount) {
        const usernames = [];
        const maxProfilesToCheck = Math.min(existingUsernames.length, 5); // Check first 5 profiles

        for (let i = 0; i < maxProfilesToCheck && usernames.length < targetCount; i++) {
            const username = existingUsernames[i];
            try {
                console.log(`🔗 Checking linked profiles from: ${username}`);
                await this.scrapeProfileLinks(username);

                // Extract links from the profile page
                const linkedUsernames = await this.extractLinkedProfiles();
                usernames.push(...linkedUsernames);

                console.log(`📊 Found ${linkedUsernames.length} linked profiles from ${username}`);

            } catch (error) {
                console.log(`⚠️  Failed to get links from ${username}: ${error.message}`);
            }
        }

        return usernames;
    }

    /**
     * Scrape trending/popular profiles
     */
    async scrapeTrendingProfiles(count) {
        const usernames = [];

        try {
            console.log('📈 Scraping trending profiles...');
            const trendingUrl = 'https://onlyfans.com/trending';

            await navigateWithRetry(this.page, trendingUrl);
            await this.page.waitForTimeout(3000);

            // Extract trending profile links
            const trendingUsernames = await this.extractProfileLinks();
            usernames.push(...trendingUsernames.slice(0, count));

            console.log(`📊 Found ${usernames.length} trending profiles`);

        } catch (error) {
            console.log(`⚠️  Failed to scrape trending profiles: ${error.message}`);
        }

        return usernames;
    }

    /**
     * Navigate to a profile to check for linked profiles
     */
    async scrapeProfileLinks(username) {
        try {
            const baseUrl = process.env.ONLYFANS_BASE_URL || 'https://onlyfans.com';
            const profileUrl = `${baseUrl}/${username}`;

            await navigateWithRetry(this.page, profileUrl);
            await this.page.waitForTimeout(2000);

        } catch (error) {
            console.log(`⚠️  Failed to navigate to profile ${username}: ${error.message}`);
        }
    }

    /**
     * Extract profile links from current page
     */
    async extractProfileLinks() {
        const usernames = [];

        try {
            // Look for profile links using various selectors
            const linkSelectors = [
                'a[href*="/"]',
                '[data-testid="profile-link"]',
                '.profile-link',
                '[class*="profile"] a'
            ];

            for (const selector of linkSelectors) {
                const links = await this.page.$$(selector);

                for (const link of links) {
                    try {
                        const href = await link.getAttribute('href');
                        if (href) {
                            const username = this.extractUsernameFromUrl(href);
                            if (username && this.isValidUsername(username)) {
                                usernames.push(username);
                            }
                        }
                    } catch (error) {
                        // Skip invalid links
                    }
                }

                // If we found links with this selector, use it
                if (usernames.length > 0) {
                    break;
                }
            }

        } catch (error) {
            console.log(`⚠️  Failed to extract profile links: ${error.message}`);
        }

        // Remove duplicates
        return [...new Set(usernames)];
    }

    /**
     * Extract linked profiles from current profile page
     */
    async extractLinkedProfiles() {
        const usernames = [];

        try {
            // Look for "mentioned" or "linked" profiles
            const mentionedSelectors = [
                '[data-testid="mentioned-profile"]',
                '.mentioned-user',
                '[class*="mention"] a',
                '.profile-mention a'
            ];

            for (const selector of mentionedSelectors) {
                const links = await this.page.$$(selector);

                for (const link of links) {
                    try {
                        const href = await link.getAttribute('href');
                        if (href) {
                            const username = this.extractUsernameFromUrl(href);
                            if (username && this.isValidUsername(username)) {
                                usernames.push(username);
                            }
                        }
                    } catch (error) {
                        // Skip invalid links
                    }
                }
            }

        } catch (error) {
            console.log(`⚠️  Failed to extract linked profiles: ${error.message}`);
        }

        return [...new Set(usernames)];
    }

    /**
     * Extract username from OnlyFans URL
     */
    extractUsernameFromUrl(url) {
        try {
            const urlObj = new URL(url, 'https://onlyfans.com');
            const pathParts = urlObj.pathname.split('/').filter(part => part.length > 0);

            if (pathParts.length > 0) {
                return pathParts[0]; // First path segment is usually the username
            }
        } catch (error) {
            // Invalid URL
        }

        return null;
    }

    /**
     * Validate username format
     */
    isValidUsername(username) {
        // Basic validation for OnlyFans usernames
        if (!username || typeof username !== 'string') {
            return false;
        }

        // Should not be reserved words
        const reservedWords = ['browse', 'discover', 'explore', 'trending', 'search', 'login', 'signup'];
        if (reservedWords.includes(username.toLowerCase())) {
            return false;
        }

        // Should be reasonable length and contain valid characters
        return username.length >= 2 &&
               username.length <= 30 &&
               /^[a-zA-Z0-9_-]+$/.test(username);
    }

    /**
     * Clean up resources
     */
    async cleanup() {
        await cleanup(this.browser, this.context, this.page);
        this.browser = null;
        this.context = null;
        this.page = null;
    }
}

module.exports = OnlyFansDiscoveryScraper;
