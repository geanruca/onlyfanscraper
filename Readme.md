Hello Sebastian.

Tho check the different pieces of this project, you can start validating that the scraper works running the tests in bin.

bin/bin/scrape-onlyfans is to run the scrapper over a list of profiles that we already have in our database

bin/bin/scrape-to-get-profiles is to run the scrapper an add new profiles into the database

I added a module with a Frontend admin panel just for local visualization using FilamentPHP

It was my first time creating a project from scratch with IA, so it was impossible to read everything, but it was super stimulating and fun.

## Code Quality Improvements

### ✅ Recent Readability Enhancements

The codebase has been reviewed and improved following Clean Code and KISS principles:

#### **PHP Service Improvements:**
- **Organized imports** with proper grouping (classes, functions, constants)
- **Added comprehensive documentation** with clear method descriptions
- **Extracted helper methods** to reduce complexity and improve reusability
- **Implemented consistent error handling** with descriptive messages
- **Added type declarations** and improved parameter validation
- **Removed hardcoded values** and replaced with configurable arrays
- **Enhanced logging** with structured debug information

#### **JavaScript Improvements:**
- **Added configuration constants** for better maintainability
- **Created helper functions** for common operations (random selection, validation)
- **Improved code organization** with clear function separation
- **Enhanced documentation** with detailed comments and usage examples
- **Better error handling** with structured error responses

#### **Bin Script Enhancements:**
- **Improved argument parsing** with switch statements for better readability
- **Added configuration arrays** for centralized settings
- **Better error messages** with helpful suggestions
- **Enhanced validation** with proper bounds checking

### 🎯 Clean Code Principles Applied

1. **KISS (Keep It Simple, Stupid)**: Complex logic broken into simple, focused methods
2. **DRY (Don't Repeat Yourself)**: Common functionality extracted into reusable helpers
3. **Single Responsibility**: Each method has one clear purpose
4. **Descriptive Naming**: Variables and methods named for clarity
5. **Consistent Formatting**: Code formatted for readability
6. **Documentation**: Comprehensive comments explaining complex logic

## How to run the bin scripts

First, make sure the scripts are executable:

```bash
chmod +x bin/bin/scrape-onlyfans
chmod +x bin/bin/scrape-to-get-profiles
```

Then you can run:

```bash
# Discover and add new profiles to database
./bin/bin/scrape-to-get-profiles --count=2
```

## Testing

Run the tests to validate the bin script functionality:

```bash
cd Laravel
./vendor/bin/phpunit tests/Feature/BinScriptTest.php
```

The test suite validates that:
- The bin script can be executed with the `--count=2` parameter
- Parameter validation works correctly
- The help system functions properly
- Error handling for invalid parameters

## How to Scrape Profile Usernames

This scraper can automatically find and extract usernames from OnlyFans profiles. Here's how it works:

### How the Username Scraping Works

The scraper uses Playwright automation to:
1. **Visit OnlyFans profiles** with anti-bot protection bypass
2. **Check if profiles are public** (skips private profiles)
3. **Extract linked usernames** from profile descriptions and content
4. **Store discovered usernames** in the database for future scraping

### Scraping a Specific Profile for Usernames

To scrape usernames from a specific profile, you can use the individual profile scraper:

```bash
cd Laravel
node scrape-profile-links.js [username]
```

**Example - Scrape usernames from mamanita profile:**
```bash
cd Laravel
node scrape-profile-links.js mamanita
```

**Output example:**
```json
{
  "success": true,
  "source_username": "mamanita",
  "profiles_found": 11,
  "profiles": [
    "nitashighrollers",
    "love_nitamarie",
    "away",
    "1957911460",
    "kinkynicole",
    "1963915647",
    "1972297147",
    "1957910756",
    "fjanexoxo",
    "1975466843",
    "anniekate78"
  ]
}
```

### Automatic Profile Discovery

To automatically discover new profiles starting from existing ones:

```bash
# Discover and add new profiles to database
./bin/bin/scrape-to-get-profiles --count=5
```

This will:
- Load all existing profiles from the database
- Scrape each profile for linked usernames
- Validate and store new usernames
- Repeat the process to find more profiles

### What the Scraper Finds

The scraper can find usernames in several ways:

1. **Profile Descriptions**: Usernames mentioned in text like "@username" or "username"
2. **Profile Links**: Direct links to other OnlyFans profiles
3. **Suggested/Followed Users**: Users shown in "suggested for you" or "followed by" sections
4. **Profile Cards**: Usernames in profile preview cards

### Example: Finding Usernames from mamanita

When scraping `https://onlyfans.com/mamanita`, the scraper found:

- **@nitashighrollers** - Found in profile description
- **@kinkynicole** - Found in profile links
- **@love_nitamarie** - Found in profile links
- And 8 more usernames...

### Private Profile Handling

The scraper automatically detects private profiles and skips them:

```json
{
  "success": false,
  "error": "Profile is private",
  "profiles": []
}
```

**Private profile indicators:**
- "Subscribe to unlock"
- "This account is private"
- "Subscribe to view"
- "Join to see"

### Tips for Successful Scraping

1. **Start with Public Profiles**: Use well-known public profiles as starting points
2. **Use Reasonable Counts**: Start with small `--count` values (2-5) to avoid overwhelming the system
3. **Check Database First**: View existing profiles before starting new discovery
4. **Monitor Progress**: The scraper shows real-time progress and discovered usernames

### Database Storage

All discovered usernames are stored with:
- Username validation
- Duplicate prevention
- Basic profile metadata
- Discovery source tracking

### Common Issues

- **Cloudflare Blocking**: The scraper includes anti-bot measures but may occasionally be blocked
- **Rate Limiting**: OnlyFans may limit requests - the scraper includes delays
- **Private Profiles**: These are automatically skipped with clear logging
- **Invalid Usernames**: Only valid usernames are stored (alphanumeric + dots/underscores)

### Advanced Usage

For more control, you can:
- Modify the browser configuration in `scrape-profile-links.js`
- Adjust the discovery algorithm in `NewProfileDiscovery.php`
- Add custom username validation rules
- Configure proxy settings for better success rates

The scraper is designed to be efficient, safe, and respectful of OnlyFans' terms of service by only accessing public content and including appropriate delays between requests.
