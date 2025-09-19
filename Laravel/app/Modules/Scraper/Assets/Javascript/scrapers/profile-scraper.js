/**
 * OnlyFans Profile Scraper
 * Scrapes individual profile data using Playwright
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

class OnlyFansProfileScraper {
    constructor() {
        this.browser = null;
        this.context = null;
        this.page = null;
    }

    /**
     * Initialize the scraper
     */
    async initialize() {
        try {
            console.log('🎭 Initializing OnlyFans Profile Scraper...');
            this.browser = await createBrowser();
            this.context = await createContext(this.browser);
            this.page = await createPage(this.context);
            console.log('✅ Profile scraper initialized successfully');
        } catch (error) {
            console.error('❌ Failed to initialize profile scraper:', error.message);
            throw error;
        }
    }

    /**
     * Scrape a single profile by username
     */
    async scrapeProfile(username) {
        if (!this.page) {
            throw new Error('Scraper not initialized. Call initialize() first.');
        }

        try {
            console.log(`🔍 Scraping profile: ${username}`);

            const baseUrl = process.env.ONLYFANS_BASE_URL || 'https://onlyfans.com';
            const profileUrl = `${baseUrl}/${username}`;

            // Navigate to profile
            await navigateWithRetry(this.page, profileUrl);

            // Wait for content to load
            await this.page.waitForTimeout(3000);

            // Extract profile data
            const profileData = await this.extractProfileData(username);

            console.log(`✅ Successfully scraped profile: ${username}`);
            return profileData;

        } catch (error) {
            console.error(`❌ Failed to scrape profile ${username}:`, error.message);
            return this.createEmptyProfile(username);
        }
    }

    /**
     * Extract profile data from the page
     */
    async extractProfileData(username) {
        const data = {
            username: username,
            scraped_at: new Date().toISOString(),
            method: 'playwright'
        };

        try {
            // Extract basic profile information
            data.name = await this.extractName();
            data.bio = await this.extractBio();
            data.likes = await this.extractLikes();
            data.followers = await this.extractFollowers();
            data.posts = await this.extractPosts();
            data.verified = await this.extractVerifiedStatus();
            data.is_public = await this.extractPublicStatus();
            data.is_private = await this.extractPrivateStatus();
            data.page_title = await this.extractPageTitle();
            data.meta_description = await this.extractMetaDescription();

        } catch (error) {
            console.log(`⚠️  Some data extraction failed: ${error.message}`);
        }

        return data;
    }

    /**
     * Extract profile name
     */
    async extractName() {
        // Try multiple selectors for name
        const selectors = [
            '[data-testid="profile-name"]',
            '.profile-name',
            'h1',
            '[class*="name"]',
            '.username'
        ];

        for (const selector of selectors) {
            const name = await extractText(this.page, selector);
            if (name && name.length > 0 && name !== username) {
                return name;
            }
        }

        return null;
    }

    /**
     * Extract profile bio
     */
    async extractBio() {
        const selectors = [
            '[data-testid="profile-bio"]',
            '.profile-bio',
            '[class*="bio"]',
            '.description',
            'meta[name="description"]'
        ];

        for (const selector of selectors) {
            const bio = await extractText(this.page, selector);
            if (bio && bio.length > 10) { // Bio should be reasonably long
                return bio;
            }
        }

        return null;
    }

    /**
     * Extract likes count
     */
    async extractLikes() {
        const selectors = [
            '[data-testid="profile-likes"]',
            '.likes-count',
            '[class*="like"]',
            '.stats-likes'
        ];

        for (const selector of selectors) {
            const likesText = await extractText(this.page, selector);
            const likes = this.parseNumber(likesText);
            if (likes > 0) {
                return likes;
            }
        }

        return 0;
    }

    /**
     * Extract followers count
     */
    async extractFollowers() {
        const selectors = [
            '[data-testid="profile-followers"]',
            '.followers-count',
            '[class*="follower"]',
            '.stats-followers'
        ];

        for (const selector of selectors) {
            const followersText = await extractText(this.page, selector);
            const followers = this.parseNumber(followersText);
            if (followers > 0) {
                return followers;
            }
        }

        return 0;
    }

    /**
     * Extract posts count
     */
    async extractPosts() {
        const selectors = [
            '[data-testid="profile-posts"]',
            '.posts-count',
            '[class*="post"]',
            '.stats-posts'
        ];

        for (const selector of selectors) {
            const postsText = await extractText(this.page, selector);
            const posts = this.parseNumber(postsText);
            if (posts >= 0) {
                return posts;
            }
        }

        return 0;
    }

    /**
     * Extract verified status
     */
    async extractVerifiedStatus() {
        const selectors = [
            '[data-testid="verified-badge"]',
            '.verified',
            '[class*="verified"]',
            '.badge-verified'
        ];

        for (const selector of selectors) {
            const element = await this.page.$(selector);
            if (element) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract public status
     */
    async extractPublicStatus() {
        // Check for private indicators first
        const privateIndicators = [
            '.private-profile',
            '[data-testid="private-profile"]',
            '.locked-content'
        ];

        for (const selector of privateIndicators) {
            const element = await this.page.$(selector);
            if (element) {
                return false; // If we find private indicators, profile is not public
            }
        }

        return true; // Default to public if no private indicators found
    }

    /**
     * Extract private status
     */
    async extractPrivateStatus() {
        return !(await this.extractPublicStatus());
    }

    /**
     * Extract page title
     */
    async extractPageTitle() {
        try {
            return await this.page.title();
        } catch (error) {
            console.log('⚠️  Failed to extract page title:', error.message);
            return null;
        }
    }

    /**
     * Extract meta description
     */
    async extractMetaDescription() {
        try {
            const metaDescription = await this.page.$('meta[name="description"]');
            if (metaDescription) {
                return await metaDescription.getAttribute('content');
            }
        } catch (error) {
            console.log('⚠️  Failed to extract meta description:', error.message);
        }
        return null;
    }

    /**
     * Parse number from text (handles K, M suffixes)
     */
    parseNumber(text) {
        if (!text) return 0;

        const cleanText = text.toString().replace(/,/g, '').toLowerCase();

        // Handle K (thousands) and M (millions)
        if (cleanText.includes('k')) {
            return Math.round(parseFloat(cleanText.replace('k', '')) * 1000);
        }
        if (cleanText.includes('m')) {
            return Math.round(parseFloat(cleanText.replace('m', '')) * 1000000);
        }

        // Extract numbers only
        const match = cleanText.match(/\d+/);
        return match ? parseInt(match[0]) : 0;
    }

    /**
     * Create empty profile data
     */
    createEmptyProfile(username) {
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
            page_title: null,
            meta_description: null,
            scraped_at: new Date().toISOString(),
            method: 'playwright-failed'
        };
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

module.exports = OnlyFansProfileScraper;
