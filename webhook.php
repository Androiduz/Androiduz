<?php
/**
 * Webhook handler for Telegram Bot
 * This file should be set as the webhook URL in Telegram
 */

require_once 'bot.php';

// Get the raw POST data
$input = file_get_contents('php://input');

// Decode the JSON data
$update = json_decode($input, true);

// Verify the update is valid
if (!$update) {
    http_response_code(400);
    exit('Invalid JSON data');
}

// Log the update (optional, for debugging)
error_log("Received update: " . $input);

try {
    // Create bot instance and process the update
    $bot = new TelegramBotManager();
    $bot->processUpdate($update);
    
    // Return success response
    http_response_code(200);
    echo 'OK';
    
} catch (Exception $e) {
    // Log the error
    error_log("Webhook error: " . $e->getMessage());
    
    // Return error response
    http_response_code(500);
    echo 'Error processing update';
}
?>