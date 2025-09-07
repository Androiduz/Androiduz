<?php
/**
 * Setup script for the Telegram Bot
 * Run this once to initialize the database and test the bot
 */

require_once 'config.php';
require_once 'database.php';
require_once 'telegram.php';

echo "🤖 Telegram Bot Setup\n";
echo "====================\n\n";

// Test database connection
echo "1. Testing database connection...\n";
try {
    $db = Database::getInstance();
    echo "✅ Database connection successful!\n\n";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
    echo "Please check your database configuration in config.php\n\n";
    exit(1);
}

// Test Telegram API connection
echo "2. Testing Telegram API connection...\n";
try {
    $telegram = new TelegramBot();
    $botInfo = $telegram->getMe();
    echo "✅ Telegram API connection successful!\n";
    echo "Bot username: @" . $botInfo['username'] . "\n";
    echo "Bot name: " . $botInfo['first_name'] . "\n\n";
} catch (Exception $e) {
    echo "❌ Telegram API connection failed: " . $e->getMessage() . "\n";
    echo "Please check your bot token in config.php\n\n";
    exit(1);
}

// Check admin configuration
echo "3. Checking admin configuration...\n";
if (ADMIN_USER_ID === 123456789) {
    echo "⚠️  WARNING: Please set your actual Telegram user ID in config.php\n";
    echo "   You can get your user ID by messaging @userinfobot\n\n";
} else {
    echo "✅ Admin user ID configured: " . ADMIN_USER_ID . "\n\n";
}

// Test database tables
echo "4. Testing database tables...\n";
try {
    $tables = $db->fetchAll("SHOW TABLES");
    $tableNames = array_column($tables, array_keys($tables[0])[0]);
    
    $requiredTables = ['groups', 'campaigns', 'campaign_results'];
    $missingTables = array_diff($requiredTables, $tableNames);
    
    if (empty($missingTables)) {
        echo "✅ All required tables exist!\n\n";
    } else {
        echo "❌ Missing tables: " . implode(', ', $missingTables) . "\n";
        echo "Tables will be created automatically when the bot runs.\n\n";
    }
} catch (Exception $e) {
    echo "❌ Error checking tables: " . $e->getMessage() . "\n\n";
}

// Setup instructions
echo "5. Setup Instructions:\n";
echo "======================\n";
echo "1. Make sure your bot token is correct in config.php\n";
echo "2. Set your Telegram user ID as ADMIN_USER_ID in config.php\n";
echo "3. Configure your database settings in config.php\n";
echo "4. Choose one of the following deployment methods:\n\n";

echo "   Option A - Webhook (Recommended for production):\n";
echo "   - Upload all files to your web server\n";
echo "   - Set webhook URL: https://yourdomain.com/webhook.php\n";
echo "   - Use: \$telegram->setWebhook('https://yourdomain.com/webhook.php');\n\n";

echo "   Option B - Polling (For development or if webhooks not available):\n";
echo "   - Run: php polling.php\n";
echo "   - Keep the script running continuously\n\n";

echo "6. Test the bot by:\n";
echo "   - Adding the bot to a test group\n";
echo "   - Sending /start to the bot in private chat\n";
echo "   - Using the inline keyboard menu\n\n";

echo "✅ Setup complete! Your bot is ready to use.\n";
?>