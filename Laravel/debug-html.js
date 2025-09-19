const axios = require('axios');
const https = require('https');

async function debugOFTVHtml() {
    const client = axios.create({
        timeout: 30000,
        httpsAgent: new https.Agent({
            rejectUnauthorized: false,
            keepAlive: true
        }),
        headers: {
            'User-Agent': 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'Accept-Language': 'en-US,en;q=0.9',
            'Accept-Encoding': 'gzip, deflate, br',
        }
    });

    try {
        console.log('🌐 Fetching OFTV profile HTML...');
        const response = await client.get('https://onlyfans.com/oftv');

        console.log(`📄 Received ${response.data.length} characters`);
        console.log('📝 First 1000 characters:');
        console.log('=' .repeat(50));
        console.log(response.data.substring(0, 1000));
        console.log('=' .repeat(50));

        // Look for common data patterns
        console.log('\n🔍 Searching for data patterns:');

        const patterns = [
            /followers["\s]*:[\s"]*(\d+)/gi,
            /"followersCount"[\s]*:[\s"]*(\d+)/gi,
            /likes["\s]*:[\s"]*(\d+)/gi,
            /"likesCount"[\s]*:[\s"]*(\d+)/gi,
            /posts["\s]*:[\s"]*(\d+)/gi,
            /"postsCount"[\s]*:[\s"]*(\d+)/gi,
            /"about"[\s]*:[\s"]*([^"]+)"/gi,
            /"bio"[\s]*:[\s"]*([^"]+)"/gi,
        ];

        for (const pattern of patterns) {
            const matches = response.data.match(pattern);
            if (matches) {
                console.log(`✅ Found ${matches.length} matches for ${pattern}:`);
                matches.slice(0, 3).forEach((match, i) => {
                    console.log(`   ${i + 1}. ${match}`);
                });
            }
        }

    } catch (error) {
        console.error('❌ Error:', error.message);
    }
}

debugOFTVHtml();
