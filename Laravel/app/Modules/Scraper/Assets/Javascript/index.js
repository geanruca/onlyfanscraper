#!/usr/bin/env node

/**
 * Main entry point for OnlyFans JavaScript scrapers
 * Routes commands to appropriate scraper modules
 */

const path = require('path');

// Import scraper modules
const OnlyFansProfileScraper = require('./scrapers/profile-scraper');
const OnlyFansDiscoveryScraper = require('./scrapers/discovery-scraper');
const OnlyFansBatchScraper = require('./scrapers/batch-scraper');

// Parse command line arguments
const [,, command, ...args] = process.argv;

async function main() {
    try {
        console.log('🚀 OnlyFans JavaScript Scraper');
        console.log('===============================');

        switch (command) {
            case 'scrape-profile':
                await handleScrapeProfile(args[0]);
                break;

            case 'discover-profiles':
                await handleDiscoverProfiles(args[0]);
                break;

            case 'batch-scrape':
                await handleBatchScrape(args[0]);
                break;

            case 'scrape-specific':
                await handleScrapeSpecific(args[0]);
                break;

            default:
                console.error('❌ Unknown command:', command);
                printUsage();
                process.exit(1);
        }

    } catch (error) {
        console.error('❌ Fatal error:', error.message);
        process.exit(1);
    }
}

async function handleScrapeProfile(username) {
    if (!username) {
        console.error('❌ Username required for scrape-profile command');
        process.exit(1);
    }

    console.log(`📝 Scraping profile: ${username}`);

    const scraper = new OnlyFansProfileScraper();

    try {
        await scraper.initialize();
        const result = await scraper.scrapeProfile(username);
        console.log(JSON.stringify(result, null, 2));
    } finally {
        await scraper.cleanup();
    }
}

async function handleDiscoverProfiles(count = '10') {
    const targetCount = parseInt(count) || 10;
    console.log(`🔍 Discovering ${targetCount} profiles`);

    const scraper = new OnlyFansDiscoveryScraper();

    try {
        await scraper.initialize();
        const usernames = await scraper.discoverProfiles(targetCount);
        console.log(JSON.stringify(usernames, null, 2));
    } finally {
        await scraper.cleanup();
    }
}

async function handleBatchScrape(count = '10') {
    const targetCount = parseInt(count) || 10;
    console.log(`🎯 Batch scraping ${targetCount} profiles`);

    const scraper = new OnlyFansBatchScraper();

    try {
        await scraper.initialize();
        const results = await scraper.discoverAndScrape(targetCount);
        console.log(JSON.stringify(results, null, 2));
    } finally {
        await scraper.cleanup();
    }
}

async function handleScrapeSpecific(usernamesJson) {
    if (!usernamesJson) {
        console.error('❌ Usernames JSON required for scrape-specific command');
        process.exit(1);
    }

    let usernames;
    try {
        usernames = JSON.parse(usernamesJson);
        if (!Array.isArray(usernames)) {
            throw new Error('Usernames must be an array');
        }
    } catch (error) {
        console.error('❌ Invalid usernames JSON:', error.message);
        process.exit(1);
    }

    console.log(`📝 Scraping ${usernames.length} specific profiles`);

    const scraper = new OnlyFansBatchScraper();

    try {
        await scraper.initialize();
        const results = await scraper.scrapeUsernames(usernames);
        console.log(JSON.stringify(results, null, 2));
    } finally {
        await scraper.cleanup();
    }
}

function printUsage() {
    console.log(`
Usage:
  node index.js <command> [arguments]

Commands:
  scrape-profile <username>          Scrape a single profile
  discover-profiles [count]          Discover new profiles (default: 10)
  batch-scrape [count]               Discover and scrape profiles (default: 10)
  scrape-specific <usernames-json>   Scrape specific list of usernames

Examples:
  node index.js scrape-profile onlyfans
  node index.js discover-profiles 20
  node index.js batch-scrape 5
  node index.js scrape-specific '["user1", "user2", "user3"]'

Environment Variables:
  ONLYFANS_BASE_URL                  Base URL for OnlyFans (default: https://onlyfans.com)
  HEADLESS                           Run in headless mode (default: true)
  TIMEOUT                            Timeout in seconds (default: 300)
  PROXY_URL                          Proxy URL for requests
`);
}

if (require.main === module) {
    main().catch(error => {
        console.error('💥 Unhandled error:', error);
        process.exit(1);
    });
}

module.exports = {
    OnlyFansProfileScraper,
    OnlyFansDiscoveryScraper,
    OnlyFansBatchScraper
};
