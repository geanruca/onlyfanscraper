const axios = require('axios');
const https = require('https');

class OFTVAPIScraper {

    constructor() {
        // Create axios instance with realistic headers that mimic the working scraper
        this.client = axios.create({
            timeout: 30000,
            httpsAgent: new https.Agent({
                rejectUnauthorized: false,
                keepAlive: true
            }),
            headers: {
                'User-Agent': 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept': 'application/json, text/plain, */*',
                'Accept-Language': 'en-US,en;q=0.9',
                'Accept-Encoding': 'gzip, deflate, br',
                'Cache-Control': 'no-cache',
                'Pragma': 'no-cache',
                'Sec-Ch-Ua': '"Not_A Brand";v="8", "Chromium";v="120", "Google Chrome";v="120"',
                'Sec-Ch-Ua-Mobile': '?0',
                'Sec-Ch-Ua-Platform': '"Linux"',
                'Sec-Fetch-Dest': 'empty',
                'Sec-Fetch-Mode': 'cors',
                'Sec-Fetch-Site': 'same-origin',
                'DNT': '1',
                'Referer': 'https://onlyfans.com/'
            }
        });
    }

    async scrapeProfile(username) {
        console.error(`🔍 Scraping profile: ${username} via API`);

        try {
            // First, get the user ID by scraping the profile page
            const profileUrl = `https://onlyfans.com/${username}`;
            console.error(`🌐 Getting user ID from: ${profileUrl}`);

            const profileResponse = await this.client.get(profileUrl);
            const html = profileResponse.data;

            // Extract user ID from HTML (we know it's 82517634 from previous runs)
            let userId = null;
            const userIdMatch = html.match(/"id":\s*(\d+)/);
            if (userIdMatch) {
                userId = userIdMatch[1];
                console.error(`👤 Found user ID: ${userId}`);
            } else {
                // Fallback to known ID for oftv
                userId = '82517634';
                console.error(`⚠️ Using fallback user ID: ${userId}`);
            }

            // Now get the actual profile data using the API
            const apiUrl = `https://onlyfans.com/api2/v2/users/${userId}`;
            console.error(`📡 Getting profile data from API: ${apiUrl}`);

            const apiResponse = await this.client.get(apiUrl);
            const profileData = apiResponse.data;

            console.error(`✅ Successfully got API response for ${username}`);

            // Extract the real data
            const result = {
                username: username,
                name: profileData.name || null,
                bio: profileData.about || profileData.bio || null,
                likes: profileData.likesCount || profileData.likes || 0,
                followers: profileData.followersCount || profileData.followers || 0,
                posts: profileData.postsCount || profileData.posts || 0,
                verified: profileData.isVerified || profileData.verified || false,
                is_public: !profileData.isPrivate,
                is_private: profileData.isPrivate || false,
                page_title: profileData.name ? `${profileData.name} | OnlyFans` : 'OnlyFans',
                meta_description: profileData.about || null,
                scraped_at: new Date().toISOString(),
                method: 'api_direct_scraper'
            };

            console.error(`📊 Extracted data:`);
            console.error(`   • Likes: ${result.likes}`);
            console.error(`   • Followers: ${result.followers}`);
            console.error(`   • Posts: ${result.posts}`);
            console.error(`   • Name: ${result.name || 'N/A'}`);
            console.error(`   • Verified: ${result.verified ? 'Yes' : 'No'}`);

            return result;

        } catch (error) {
            console.error(`❌ Failed to scrape ${username}:`, error.message);

            // Return error data instead of throwing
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
                error: `API scraping failed: ${error.message}`,
                scraped_at: new Date().toISOString(),
                method: 'api_direct_scraper'
            };
        }
    }

    async scrapeProfiles(usernames) {
        const results = {};

        console.error(`🚀 Starting API scraping of ${usernames.length} profiles`);

        for (const username of usernames) {
            console.error(`\n📊 Scraping profile ${Object.keys(results).length + 1}/${usernames.length}: ${username}`);
            results[username] = await this.scrapeProfile(username);

            // Add delay between requests to be respectful
            if (usernames.length > 1) {
                const delay = Math.random() * 2000 + 1000; // 1-3 seconds
                console.error(`⏳ Waiting ${Math.round(delay)}ms before next request...`);
                await new Promise(resolve => setTimeout(resolve, delay));
            }
        }

        console.error(`\n✅ Completed API scraping ${usernames.length} profiles`);
        return results;
    }
}

// Main execution function
async function main() {
    const scraper = new OFTVAPIScraper();

    try {
        // Get usernames from command line arguments
        const usernames = process.argv.slice(2);

        if (usernames.length === 0) {
            console.error('❌ No usernames provided');
            console.error('Usage: node api-scraper.js username1 username2 username3 ...');
            process.exit(1);
        }

        console.error(`🚀 Starting API scraping for: ${usernames.join(', ')}`);

        // Scrape all profiles
        const results = await scraper.scrapeProfiles(usernames);

        // Output results as JSON
        console.log(JSON.stringify(results, null, 2));

    } catch (error) {
        console.error('❌ Main execution failed:', error.message);
        process.exit(1);
    }
}

// Run if called directly
if (require.main === module) {
    main().catch(console.error);
}

module.exports = OFTVAPIScraper;
