/**
 * Browser utilities for OnlyFans scraping operations
 * Provides common browser automation functions and helpers
 */

const { chromium } = require('playwright');
const BROWSER_CONFIG = require('../config/browser-config');

/**
 * Get random item from array
 */
function getRandomItem(array) {
    return array[Math.floor(Math.random() * array.length)];
}

/**
 * Get random user agent
 */
function getRandomUserAgent() {
    return getRandomItem(BROWSER_CONFIG.USER_AGENTS);
}

/**
 * Create browser instance with stealth settings
 */
async function createBrowser(options = {}) {
    const defaultOptions = {
        headless: true,
        args: BROWSER_CONFIG.BROWSER_ARGS,
        ...options
    };

    console.log('🚀 Launching browser with stealth settings...');
    return await chromium.launch(defaultOptions);
}

/**
 * Create browser context with realistic settings
 */
async function createContext(browser, options = {}) {
    const defaultOptions = {
        viewport: BROWSER_CONFIG.VIEWPORT,
        userAgent: getRandomUserAgent(),
        ...BROWSER_CONFIG.CONTEXT_SETTINGS,
        ...options
    };

    console.log('📄 Creating browser context...');
    return await browser.newContext(defaultOptions);
}

/**
 * Create page with anti-detection measures
 */
async function createPage(context) {
    const page = await context.newPage();

    // Add anti-detection scripts
    await page.addInitScript(() => {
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
    });

    console.log('📄 Page created with anti-detection measures');
    return page;
}

/**
 * Navigate to URL with error handling and retries
 */
async function navigateWithRetry(page, url, options = {}) {
    const maxRetries = BROWSER_CONFIG.RETRY.maxAttempts;
    const delay = BROWSER_CONFIG.RETRY.delayMs;

    for (let attempt = 1; attempt <= maxRetries; attempt++) {
        try {
            console.log(`🌐 Navigating to ${url} (attempt ${attempt}/${maxRetries})...`);

            await page.goto(url, {
                waitUntil: 'networkidle',
                timeout: BROWSER_CONFIG.TIMEOUTS.pageLoad,
                ...options
            });

            // Wait for content to load
            await page.waitForTimeout(2000);

            // Check if we got a valid response
            const title = await page.title();
            if (title && !title.includes('Just a moment') && !title.includes('Cloudflare')) {
                console.log('✅ Navigation successful');
                return true;
            }

            throw new Error('Detected Cloudflare or invalid response');

        } catch (error) {
            console.log(`❌ Navigation attempt ${attempt} failed: ${error.message}`);

            if (attempt === maxRetries) {
                throw new Error(`Failed to navigate after ${maxRetries} attempts: ${error.message}`);
            }

            console.log(`⏳ Waiting ${delay}ms before retry...`);
            await page.waitForTimeout(delay);
        }
    }
}

/**
 * Wait for element with timeout
 */
async function waitForElement(page, selector, options = {}) {
    const defaultOptions = {
        timeout: BROWSER_CONFIG.TIMEOUTS.element,
        ...options
    };

    try {
        await page.waitForSelector(selector, defaultOptions);
        return true;
    } catch (error) {
        console.log(`⚠️  Element not found: ${selector}`);
        return false;
    }
}

/**
 * Extract text content from element
 */
async function extractText(page, selector, defaultValue = '') {
    try {
        const element = await page.$(selector);
        if (element) {
            const text = await element.textContent();
            return text ? text.trim() : defaultValue;
        }
    } catch (error) {
        console.log(`⚠️  Failed to extract text from ${selector}: ${error.message}`);
    }
    return defaultValue;
}

/**
 * Extract attribute from element
 */
async function extractAttribute(page, selector, attribute, defaultValue = '') {
    try {
        const element = await page.$(selector);
        if (element) {
            const value = await element.getAttribute(attribute);
            return value || defaultValue;
        }
    } catch (error) {
        console.log(`⚠️  Failed to extract attribute ${attribute} from ${selector}: ${error.message}`);
    }
    return defaultValue;
}

/**
 * Take screenshot for debugging
 */
async function takeScreenshot(page, filename = 'debug-screenshot.png') {
    try {
        await page.screenshot({ path: filename, fullPage: true });
        console.log(`📸 Screenshot saved: ${filename}`);
    } catch (error) {
        console.log(`⚠️  Failed to take screenshot: ${error.message}`);
    }
}

/**
 * Clean up browser resources
 */
async function cleanup(browser, context = null, page = null) {
    try {
        if (page) await page.close();
        if (context) await context.close();
        if (browser) await browser.close();
        console.log('🧹 Browser resources cleaned up');
    } catch (error) {
        console.log(`⚠️  Error during cleanup: ${error.message}`);
    }
}

module.exports = {
    getRandomItem,
    getRandomUserAgent,
    createBrowser,
    createContext,
    createPage,
    navigateWithRetry,
    waitForElement,
    extractText,
    extractAttribute,
    takeScreenshot,
    cleanup
};
