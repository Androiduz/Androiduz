<?php
/**
 * Polling script for Telegram Bot
 * Use this if you can't set up webhooks
 */

require_once 'bot.php';

// Set up error handling
set_error_handler(function($severity, $message, $file, $line) {
    error_log("PHP Error: $message in $file on line $line");
});

// Set up exception handling
set_exception_handler(function($exception) {
    error_log("Uncaught exception: " . $exception->getMessage());
});

echo "Starting Telegram Bot polling...\n";

$bot = new TelegramBotManager();
$telegram = new TelegramBot();
$lastUpdateId = 0;

while (true) {
    try {
        // Get updates
        $updates = $telegram->getUpdates($lastUpdateId + 1, 100, 30);
        
        if (empty($updates)) {
            continue;
        }
        
        // Process each update
        foreach ($updates as $update) {
            $bot->processUpdate($update);
            $lastUpdateId = max($lastUpdateId, $update['update_id']);
        }
        
        // Small delay to prevent overwhelming the API
        sleep(1);
        
    } catch (Exception $e) {
        error_log("Polling error: " . $e->getMessage());
        sleep(5); // Wait 5 seconds before retrying
    }
}
?>