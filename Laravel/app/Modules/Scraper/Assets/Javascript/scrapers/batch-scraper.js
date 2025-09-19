/**
 * OnlyFans Batch Scraper
 * Handles batch operations for profile discovery and scraping
 */

const OnlyFansProfileScraper = require('./profile-scraper');
const OnlyFansDiscoveryScraper = require('./discovery-scraper');

class OnlyFansBatchScraper {
    constructor() {
        this.profileScraper = null;
        this.discoveryScraper = null;
    }

    /**
     * Initialize both scrapers
     */
    async initialize() {
        try {
            console.log('🚀 Initializing OnlyFans Batch Scraper...');

            this.profileScraper = new OnlyFansProfileScraper();
            this.discoveryScraper = new OnlyFansDiscoveryScraper();

            await this.profileScraper.initialize();
            await this.discoveryScraper.initialize();

            console.log('✅ Batch scraper initialized successfully');
        } catch (error) {
            console.error('❌ Failed to initialize batch scraper:', error.message);
            throw error;
        }
    }

    /**
     * Discover and scrape profiles in batch
     */
    async discoverAndScrape(targetCount = 10) {
        if (!this.discoveryScraper || !this.profileScraper) {
            throw new Error('Batch scraper not initialized. Call initialize() first.');
        }

        console.log(`🎯 Starting batch discovery and scraping for ${targetCount} profiles...`);

        const results = [];
        let discoveredUsernames = [];

        try {
            // Step 1: Discover profiles
            console.log('🔍 Phase 1: Discovering profiles...');
            discoveredUsernames = await this.discoveryScraper.discoverProfiles(targetCount);

            if (discoveredUsernames.length === 0) {
                console.log('⚠️  No profiles discovered');
                return results;
            }

            console.log(`📊 Discovered ${discoveredUsernames.length} profiles to scrape`);

            // Step 2: Scrape each profile
            console.log('🔄 Phase 2: Scraping profiles...');
            for (let i = 0; i < discoveredUsernames.length; i++) {
                const username = discoveredUsernames[i];
                console.log(`📝 Scraping ${i + 1}/${discoveredUsernames.length}: ${username}`);

                try {
                    const profileData = await this.profileScraper.scrapeProfile(username);
                    results.push(profileData);

                    // Add small delay between requests to be respectful
                    if (i < discoveredUsernames.length - 1) {
                        const delay = 1000 + Math.random() * 2000; // 1-3 second random delay
                        console.log(`⏳ Waiting ${Math.round(delay)}ms before next profile...`);
                        await new Promise(resolve => setTimeout(resolve, delay));
                    }

                } catch (error) {
                    console.error(`❌ Failed to scrape ${username}:`, error.message);

                    // Add failed result
                    results.push({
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
                        method: 'batch-failed',
                        error: error.message
                    });
                }
            }

            console.log(`✅ Batch scraping completed. Scraped ${results.length} profiles.`);
            return results;

        } catch (error) {
            console.error('❌ Batch scraping failed:', error.message);
            return results;
        }
    }

    /**
     * Scrape specific list of usernames
     */
    async scrapeUsernames(usernames) {
        if (!this.profileScraper) {
            throw new Error('Batch scraper not initialized. Call initialize() first.');
        }

        console.log(`🎯 Scraping ${usernames.length} specific profiles...`);

        const results = [];

        for (let i = 0; i < usernames.length; i++) {
            const username = usernames[i];
            console.log(`📝 Scraping ${i + 1}/${usernames.length}: ${username}`);

            try {
                const profileData = await this.profileScraper.scrapeProfile(username);
                results.push(profileData);

                // Add delay between requests
                if (i < usernames.length - 1) {
                    const delay = 1000 + Math.random() * 2000;
                    console.log(`⏳ Waiting ${Math.round(delay)}ms...`);
                    await new Promise(resolve => setTimeout(resolve, delay));
                }

            } catch (error) {
                console.error(`❌ Failed to scrape ${username}:`, error.message);
                results.push(this.createFailedResult(username, error.message));
            }
        }

        console.log(`✅ Specific scraping completed. Scraped ${results.length} profiles.`);
        return results;
    }

    /**
     * Get discovery statistics
     */
    async getDiscoveryStats() {
        if (!this.discoveryScraper) {
            return { error: 'Discovery scraper not initialized' };
        }

        return {
            discoveredCount: this.discoveryScraper.discoveredProfiles.size,
            lastDiscovery: new Date().toISOString()
        };
    }

    /**
     * Create failed result entry
     */
    createFailedResult(username, error) {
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
            method: 'batch-failed',
            error: error
        };
    }

    /**
     * Clean up resources
     */
    async cleanup() {
        try {
            if (this.profileScraper) {
                await this.profileScraper.cleanup();
            }
            if (this.discoveryScraper) {
                await this.discoveryScraper.cleanup();
            }
            console.log('🧹 Batch scraper resources cleaned up');
        } catch (error) {
            console.log(`⚠️  Error during batch scraper cleanup: ${error.message}`);
        }
    }
}

module.exports = OnlyFansBatchScraper;
