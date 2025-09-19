/**
 * Utility functions for OnlyFans scrapers
 */

/**
 * Validate OnlyFans username format
 */
function isValidUsername(username) {
    if (!username || typeof username !== 'string') {
        return false;
    }

    // Should not be reserved words
    const reservedWords = [
        'browse', 'discover', 'explore', 'trending', 'search',
        'login', 'signup', 'auth', 'account', 'settings',
        'help', 'support', 'about', 'terms', 'privacy'
    ];

    if (reservedWords.includes(username.toLowerCase())) {
        return false;
    }

    // Should be reasonable length and contain valid characters
    return username.length >= 2 &&
           username.length <= 30 &&
           /^[a-zA-Z0-9_-]+$/.test(username);
}

/**
 * Extract username from OnlyFans URL
 */
function extractUsernameFromUrl(url) {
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
 * Parse number from text (handles K, M, B suffixes)
 */
function parseNumber(text) {
    if (!text) return 0;

    const cleanText = text.toString().replace(/[,\s]/g, '').toLowerCase();

    // Handle various suffixes
    const multipliers = {
        'k': 1000,
        'm': 1000000,
        'b': 1000000000,
        't': 1000000000000
    };

    for (const [suffix, multiplier] of Object.entries(multipliers)) {
        if (cleanText.includes(suffix)) {
            const number = parseFloat(cleanText.replace(suffix, ''));
            return Math.round(number * multiplier);
        }
    }

    // Extract numbers only
    const match = cleanText.match(/\d+/);
    return match ? parseInt(match[0]) : 0;
}

/**
 * Clean and normalize text content
 */
function cleanText(text) {
    if (!text) return '';

    return text
        .toString()
        .trim()
        .replace(/\s+/g, ' ') // Normalize whitespace
        .replace(/\n+/g, ' ') // Replace newlines with spaces
        .substring(0, 1000); // Limit length
}

/**
 * Check if profile data is empty/minimal
 */
function isEmptyProfileData(data) {
    if (!data) return true;

    return (!data.name || data.name.trim() === '') &&
           (!data.bio || data.bio.trim() === '') &&
           (data.likes === 0 || data.likes === null) &&
           (data.followers === 0 || data.followers === null);
}

/**
 * Merge profile data, preferring non-null values
 */
function mergeProfileData(existing, newData) {
    const merged = { ...existing };

    // Update fields if new data has valid values
    Object.keys(newData).forEach(key => {
        if (newData[key] !== null && newData[key] !== undefined && newData[key] !== '') {
            merged[key] = newData[key];
        }
    });

    // Update scraped_at to most recent
    merged.scraped_at = new Date().toISOString();

    return merged;
}

/**
 * Generate a delay between requests to be respectful
 */
function generateRespectfulDelay(minMs = 1000, maxMs = 3000) {
    return Math.floor(Math.random() * (maxMs - minMs + 1)) + minMs;
}

/**
 * Check if URL is a valid OnlyFans profile URL
 */
function isValidProfileUrl(url) {
    try {
        const urlObj = new URL(url);
        return urlObj.hostname === 'onlyfans.com' ||
               urlObj.hostname === 'www.onlyfans.com';
    } catch (error) {
        return false;
    }
}

/**
 * Extract profile URLs from HTML content
 */
function extractProfileUrlsFromHtml(html) {
    const urls = [];
    const profileRegex = /https?:\/\/(?:www\.)?onlyfans\.com\/([a-zA-Z0-9_-]+)/g;

    let match;
    while ((match = profileRegex.exec(html)) !== null) {
        const url = match[0];
        const username = match[1];

        if (isValidUsername(username)) {
            urls.push(url);
        }
    }

    return [...new Set(urls)]; // Remove duplicates
}

/**
 * Create standardized profile data structure
 */
function createProfileDataTemplate(username) {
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
        method: 'unknown'
    };
}

/**
 * Validate profile data structure
 */
function validateProfileData(data) {
    const requiredFields = ['username', 'scraped_at'];
    const errors = [];

    for (const field of requiredFields) {
        if (!data[field]) {
            errors.push(`Missing required field: ${field}`);
        }
    }

    if (data.username && !isValidUsername(data.username)) {
        errors.push('Invalid username format');
    }

    return {
        isValid: errors.length === 0,
        errors: errors
    };
}

module.exports = {
    isValidUsername,
    extractUsernameFromUrl,
    parseNumber,
    cleanText,
    isEmptyProfileData,
    mergeProfileData,
    generateRespectfulDelay,
    isValidProfileUrl,
    extractProfileUrlsFromHtml,
    createProfileDataTemplate,
    validateProfileData
};
