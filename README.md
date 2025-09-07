# Professional Telegram Bot

A professional Telegram bot built in PHP with MySQL integration, designed to handle 100,000+ groups with advanced features including group management, message broadcasting, and comprehensive statistics.

## Features

### 🎯 Core Functionality
- **Automatic Group Registration**: Detects when bot is added to groups and registers them in database
- **Admin Rights Detection**: Automatically detects if bot has admin privileges in each group
- **Professional Welcome Messages**: Sends branded welcome messages to new groups
- **Modern Interface**: Uses inline keyboards instead of primitive text commands

### 📊 Statistics Dashboard
- Total groups count
- Admin vs non-admin groups breakdown
- Growth statistics (today, this week, this month)
- Real-time updates with UTC timezone support

### 📤 Message Broadcasting
- Send messages to all registered groups
- Rate limiting (12 messages/second) to respect Telegram limits
- Real-time progress tracking
- Duplicate prevention
- Detailed success/failure reporting

### 📜 Campaign History
- Track all message campaigns
- Success/failure rates
- Timestamped history
- Detailed error logging

### 🛡️ Professional Quality
- PDO with prepared statements (no SQL injection)
- Graceful error handling
- Optimized for 100K+ groups
- Clean, production-ready code
- Proper function separation

## Installation

### 1. Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- cURL extension
- PDO MySQL extension

### 2. Database Setup
Create a MySQL database and update the configuration:

```sql
CREATE DATABASE telegram_bot CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Configuration
Edit `config.php` with your settings:

```php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'telegram_bot');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');

// Telegram Bot configuration
define('BOT_TOKEN', 'your_bot_token_here');
define('BOT_USERNAME', 'your_bot_username');

// Admin configuration
define('ADMIN_USER_ID', 123456789); // Your Telegram user ID
```

### 4. Bot Token Setup
1. Create a new bot with [@BotFather](https://t.me/botfather)
2. Get your bot token
3. Update `BOT_TOKEN` in `config.php`
4. Get your user ID from [@userinfobot](https://t.me/userinfobot)
5. Update `ADMIN_USER_ID` in `config.php`

### 5. Run Setup
```bash
php setup.php
```

## Deployment

### Option A: Webhook (Recommended)
1. Upload all files to your web server
2. Set webhook URL:
```php
$telegram = new TelegramBot();
$telegram->setWebhook('https://yourdomain.com/webhook.php');
```

### Option B: Polling (Development)
```bash
php polling.php
```

## Usage

### Admin Interface
The bot provides a modern inline keyboard interface:

- **📊 Statistics**: View comprehensive group statistics
- **✉️ Send Message**: Broadcast messages to all groups
- **📜 History**: View past campaign results

### Group Management
- Bot automatically registers when added to groups
- Sends professional welcome messages
- Tracks admin status
- Monitors group activity

### Message Broadcasting
1. Click "✉️ Send Message"
2. Compose your message (HTML formatting supported)
3. Confirm sending
4. Monitor real-time progress
5. View results in history

## Database Schema

### Groups Table
```sql
CREATE TABLE groups (
    chat_id BIGINT PRIMARY KEY,
    title VARCHAR(255),
    is_admin TINYINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Campaigns Table
```sql
CREATE TABLE campaigns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    message_text TEXT,
    total_groups INT,
    successful_sends INT,
    failed_sends INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Campaign Results Table
```sql
CREATE TABLE campaign_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT,
    chat_id BIGINT,
    status ENUM('success', 'failed') DEFAULT 'failed',
    error_message TEXT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE
);
```

## Performance Optimization

### For 100K+ Groups
- Database indexes on frequently queried columns
- Batch processing for message sending
- Rate limiting to respect Telegram API limits
- Efficient PDO prepared statements
- Memory-optimized group processing

### Rate Limiting
- 12 messages per second (safe limit)
- Batch processing with delays
- Progress tracking for long operations
- Error handling and retry logic

## Security Features

- PDO prepared statements prevent SQL injection
- Admin-only access control
- Input validation and sanitization
- Error logging without exposing sensitive data
- Secure webhook handling

## File Structure

```
/
├── config.php          # Configuration settings
├── database.php        # Database connection and management
├── telegram.php        # Telegram API wrapper
├── keyboard.php        # Inline keyboard builders
├── group_manager.php   # Group management functionality
├── message_sender.php  # Message broadcasting system
├── bot.php            # Main bot logic
├── webhook.php        # Webhook handler
├── polling.php        # Polling script
├── setup.php          # Setup and testing script
└── README.md          # This file
```

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   - Check database credentials in `config.php`
   - Ensure MySQL server is running
   - Verify database exists

2. **Telegram API Errors**
   - Verify bot token is correct
   - Check bot permissions
   - Ensure webhook URL is accessible

3. **Permission Denied**
   - Verify ADMIN_USER_ID is set correctly
   - Get your user ID from @userinfobot

4. **Message Sending Fails**
   - Check rate limiting settings
   - Verify group permissions
   - Review error logs

### Logs
Check PHP error logs for detailed error information:
```bash
tail -f /var/log/php_errors.log
```

## Support

For issues and questions:
1. Check the troubleshooting section
2. Review error logs
3. Verify configuration settings
4. Test with setup.php script

## License

This project is open source and available under the MIT License.