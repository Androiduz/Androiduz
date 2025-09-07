<?php
/**
 * Main Telegram Bot class
 */

require_once 'config.php';
require_once 'database.php';
require_once 'telegram.php';
require_once 'keyboard.php';
require_once 'group_manager.php';
require_once 'message_sender.php';

class TelegramBotManager {
    private $telegram;
    private $groupManager;
    private $messageSender;
    private $db;
    
    public function __construct() {
        $this->telegram = new TelegramBot();
        $this->groupManager = new GroupManager();
        $this->messageSender = new MessageSender();
        $this->db = Database::getInstance();
    }
    
    /**
     * Process incoming updates
     */
    public function processUpdate($update) {
        try {
            // Handle different types of updates
            if (isset($update['message'])) {
                $this->handleMessage($update['message']);
            } elseif (isset($update['callback_query'])) {
                $this->handleCallbackQuery($update['callback_query']);
            } elseif (isset($update['my_chat_member'])) {
                $this->handleChatMemberUpdate($update['my_chat_member']);
            }
        } catch (Exception $e) {
            error_log("Error processing update: " . $e->getMessage());
        }
    }
    
    /**
     * Handle incoming messages
     */
    private function handleMessage($message) {
        $chatId = $message['chat']['id'];
        $userId = $message['from']['id'];
        $text = $message['text'] ?? '';
        
        // Check if user is admin
        if ($userId != ADMIN_USER_ID) {
            $this->telegram->sendMessage($chatId, "❌ Access denied. Only administrators can use this bot.");
            return;
        }
        
        // Handle different message types
        if ($text === '/start') {
            $this->showMainMenu($chatId);
        } elseif (strpos($text, '/send_') === 0) {
            // Handle message sending
            $messageId = substr($text, 6);
            $this->handleMessageSending($chatId, $messageId);
        } else {
            // Check if user is in message composition mode
            $this->handleMessageComposition($chatId, $text);
        }
    }
    
    /**
     * Handle callback queries from inline keyboards
     */
    private function handleCallbackQuery($callbackQuery) {
        $chatId = $callbackQuery['message']['chat']['id'];
        $messageId = $callbackQuery['message']['message_id'];
        $userId = $callbackQuery['from']['id'];
        $data = $callbackQuery['data'];
        
        // Check if user is admin
        if ($userId != ADMIN_USER_ID) {
            $this->telegram->answerCallbackQuery($callbackQuery['id'], "❌ Access denied.");
            return;
        }
        
        try {
            switch ($data) {
                case 'main_menu':
                    $this->showMainMenu($chatId, $messageId);
                    break;
                    
                case 'stats':
                    $this->showStatistics($chatId, $messageId);
                    break;
                    
                case 'detailed_stats':
                    $this->showDetailedStatistics($chatId, $messageId);
                    break;
                    
                case 'send_message':
                    $this->showSendMessageMenu($chatId, $messageId);
                    break;
                    
                case 'compose_message':
                    $this->startMessageComposition($chatId, $messageId);
                    break;
                    
                case 'history':
                    $this->showHistory($chatId, $messageId);
                    break;
                    
                default:
                    if (strpos($data, 'history_page_') === 0) {
                        $page = (int)substr($data, 13);
                        $this->showHistory($chatId, $messageId, $page);
                    } elseif (strpos($data, 'confirm_send_') === 0) {
                        $messageId = substr($data, 14);
                        $this->confirmMessageSending($chatId, $messageId);
                    } elseif ($data === 'cancel_send') {
                        $this->showMainMenu($chatId, $messageId);
                    }
                    break;
            }
            
            $this->telegram->answerCallbackQuery($callbackQuery['id']);
        } catch (Exception $e) {
            error_log("Error handling callback query: " . $e->getMessage());
            $this->telegram->answerCallbackQuery($callbackQuery['id'], "❌ An error occurred.");
        }
    }
    
    /**
     * Handle chat member updates (bot added/removed from groups)
     */
    private function handleChatMemberUpdate($chatMember) {
        $chatId = $chatMember['chat']['id'];
        $newStatus = $chatMember['new_chat_member']['status'];
        $oldStatus = $chatMember['old_chat_member']['status'];
        
        // Bot was added to group
        if ($oldStatus === 'left' && $newStatus === 'member') {
            $this->handleBotAddedToGroup($chatId);
        }
        // Bot was made admin
        elseif ($newStatus === 'administrator') {
            $this->handleBotMadeAdmin($chatId);
        }
        // Bot was removed from group
        elseif ($oldStatus !== 'left' && $newStatus === 'left') {
            $this->handleBotRemovedFromGroup($chatId);
        }
    }
    
    /**
     * Handle bot being added to a group
     */
    private function handleBotAddedToGroup($chatId) {
        try {
            // Get chat information
            $chatInfo = $this->telegram->getChat($chatId);
            $title = $chatInfo['title'] ?? 'Unknown Group';
            
            // Check if bot is admin
            $isAdmin = $this->groupManager->checkAdminStatus($chatId);
            
            // Register group
            $isNewGroup = $this->groupManager->registerGroup($chatId, $title, $isAdmin);
            
            // Send welcome message
            if ($isNewGroup) {
                $this->groupManager->sendWelcomeMessage($chatId);
            }
            
            // Notify admin
            $this->telegram->sendMessage(ADMIN_USER_ID, 
                "🎉 Bot added to new group!\n" .
                "📝 Title: " . $title . "\n" .
                "🆔 Chat ID: " . $chatId . "\n" .
                "👑 Admin: " . ($isAdmin ? "Yes" : "No")
            );
            
        } catch (Exception $e) {
            error_log("Error handling bot added to group: " . $e->getMessage());
        }
    }
    
    /**
     * Handle bot being made admin
     */
    private function handleBotMadeAdmin($chatId) {
        try {
            // Update group admin status
            $this->db->execute(
                "UPDATE groups SET is_admin = 1 WHERE chat_id = ?",
                [$chatId]
            );
            
            // Notify admin
            $this->telegram->sendMessage(ADMIN_USER_ID, 
                "👑 Bot promoted to admin in group!\n" .
                "🆔 Chat ID: " . $chatId
            );
            
        } catch (Exception $e) {
            error_log("Error handling bot made admin: " . $e->getMessage());
        }
    }
    
    /**
     * Handle bot being removed from group
     */
    private function handleBotRemovedFromGroup($chatId) {
        try {
            // Update group status (mark as non-admin or remove)
            $this->db->execute(
                "UPDATE groups SET is_admin = 0 WHERE chat_id = ?",
                [$chatId]
            );
            
            // Notify admin
            $this->telegram->sendMessage(ADMIN_USER_ID, 
                "👋 Bot removed from group!\n" .
                "🆔 Chat ID: " . $chatId
            );
            
        } catch (Exception $e) {
            error_log("Error handling bot removed from group: " . $e->getMessage());
        }
    }
    
    /**
     * Show main menu
     */
    private function showMainMenu($chatId, $messageId = null) {
        $text = "🤖 <b>Professional Telegram Bot Manager</b>\n\n" .
                "Welcome to your bot administration panel!\n" .
                "Choose an option from the menu below:";
        
        $keyboard = KeyboardBuilder::getMainMenu();
        
        if ($messageId) {
            $this->telegram->editMessageText($chatId, $messageId, $text, [
                'reply_markup' => json_encode($keyboard)
            ]);
        } else {
            $this->telegram->sendMessage($chatId, $text, [
                'reply_markup' => json_encode($keyboard)
            ]);
        }
    }
    
    /**
     * Show statistics
     */
    private function showStatistics($chatId, $messageId) {
        try {
            $stats = $this->groupManager->getStatistics();
            $text = $this->groupManager->formatStatistics($stats);
            $keyboard = KeyboardBuilder::getStatsMenu();
            
            $this->telegram->editMessageText($chatId, $messageId, $text, [
                'reply_markup' => json_encode($keyboard)
            ]);
        } catch (Exception $e) {
            $this->telegram->editMessageText($chatId, $messageId, 
                "❌ Error loading statistics: " . $e->getMessage());
        }
    }
    
    /**
     * Show detailed statistics
     */
    private function showDetailedStatistics($chatId, $messageId) {
        try {
            $stats = $this->groupManager->getStatistics();
            $totalGroups = $this->groupManager->getGroupsCount();
            
            $text = "📊 <b>Detailed Statistics</b>\n\n";
            $text .= "📈 <b>Total Groups:</b> " . number_format($totalGroups) . "\n";
            $text .= "👑 <b>Admin Groups:</b> " . number_format($stats['admin_groups']) . "\n";
            $text .= "👥 <b>Non-Admin Groups:</b> " . number_format($stats['non_admin_groups']) . "\n\n";
            
            $adminPercentage = $totalGroups > 0 ? round(($stats['admin_groups'] / $totalGroups) * 100, 1) : 0;
            $text .= "📊 <b>Admin Rate:</b> " . $adminPercentage . "%\n\n";
            
            $text .= "📅 <b>Growth Statistics:</b>\n";
            $text .= "• Today: " . number_format($stats['today']) . " groups\n";
            $text .= "• This Week: " . number_format($stats['this_week']) . " groups\n";
            $text .= "• This Month: " . number_format($stats['this_month']) . " groups\n\n";
            
            $text .= "🕐 <i>Last updated: " . date('Y-m-d H:i:s T') . "</i>";
            
            $keyboard = KeyboardBuilder::getStatsMenu();
            
            $this->telegram->editMessageText($chatId, $messageId, $text, [
                'reply_markup' => json_encode($keyboard)
            ]);
        } catch (Exception $e) {
            $this->telegram->editMessageText($chatId, $messageId, 
                "❌ Error loading detailed statistics: " . $e->getMessage());
        }
    }
    
    /**
     * Show send message menu
     */
    private function showSendMessageMenu($chatId, $messageId) {
        $text = "✉️ <b>Send Message to All Groups</b>\n\n" .
                "Use this feature to send important announcements to all registered groups.\n\n" .
                "⚠️ <b>Important:</b>\n" .
                "• Messages will be sent to ALL groups in the database\n" .
                "• Rate limiting is applied (12 messages/second)\n" .
                "• Progress will be shown in real-time\n" .
                "• Results will be saved for history";
        
        $keyboard = KeyboardBuilder::getSendMessageMenu();
        
        $this->telegram->editMessageText($chatId, $messageId, $text, [
            'reply_markup' => json_encode($keyboard)
        ]);
    }
    
    /**
     * Start message composition
     */
    private function startMessageComposition($chatId, $messageId) {
        $text = "📝 <b>Compose Your Message</b>\n\n" .
                "Please send your message text. You can use HTML formatting:\n\n" .
                "• <b>Bold text</b>\n" .
                "• <i>Italic text</i>\n" .
                "• <u>Underlined text</u>\n" .
                "• <code>Code text</code>\n" .
                "• <pre>Preformatted text</pre>\n\n" .
                "⚠️ <b>Note:</b> The message will be sent to ALL groups!";
        
        $keyboard = KeyboardBuilder::getCancelKeyboard();
        
        $this->telegram->editMessageText($chatId, $messageId, $text, [
            'reply_markup' => json_encode($keyboard)
        ]);
    }
    
    /**
     * Handle message composition
     */
    private function handleMessageComposition($chatId, $text) {
        // Check if user is in composition mode (this is a simplified check)
        // In a real implementation, you'd store user state in database
        
        if (strlen($text) > 10) { // Assume any long text is a message to send
            $this->confirmMessageSending($chatId, null, $text);
        }
    }
    
    /**
     * Confirm message sending
     */
    private function confirmMessageSending($chatId, $messageId, $messageText = null) {
        if ($messageText) {
            // Store message temporarily (in real implementation, use database)
            $tempMessageId = uniqid();
            // For now, we'll use the message text directly
        }
        
        $text = "📤 <b>Confirm Message Sending</b>\n\n";
        $text .= "📝 <b>Message Preview:</b>\n" . ($messageText ?: "Message ID: " . $messageId) . "\n\n";
        $text .= "⚠️ <b>This message will be sent to ALL groups!</b>\n\n";
        $text .= "Are you sure you want to proceed?";
        
        $keyboard = KeyboardBuilder::getConfirmationKeyboard($messageId ?: $tempMessageId);
        
        $this->telegram->sendMessage($chatId, $text, [
            'reply_markup' => json_encode($keyboard)
        ]);
    }
    
    /**
     * Handle message sending
     */
    private function handleMessageSending($chatId, $messageId) {
        try {
            $totalGroups = $this->groupManager->getGroupsCount();
            
            if ($totalGroups === 0) {
                $this->telegram->sendMessage($chatId, "❌ No groups found in database.");
                return;
            }
            
            // Start sending process
            $progressMessage = $this->telegram->sendMessage($chatId, 
                "📤 Starting message sending process...\n" .
                "📊 Total groups: " . number_format($totalGroups)
            );
            
            $progressMessageId = $progressMessage['message_id'];
            
            // Create progress callback
            $progressCallback = function($processed, $total, $successful, $failed) use ($chatId, $progressMessageId) {
                $progressText = $this->messageSender->formatProgress($processed, $total, $successful, $failed);
                $this->telegram->editMessageText($chatId, $progressMessageId, $progressText);
            };
            
            // Send message (using a sample message for demo)
            $sampleMessage = "📢 <b>Important Announcement</b>\n\nThis is a test message sent to all groups.";
            $result = $this->messageSender->sendToAllGroups($sampleMessage, $progressCallback);
            
            // Send final results
            $finalText = "✅ <b>Message Sending Completed!</b>\n\n";
            $finalText .= "📊 <b>Results:</b>\n";
            $finalText .= "• Total Groups: " . number_format($result['total_groups']) . "\n";
            $finalText .= "• Successful: " . number_format($result['successful']) . "\n";
            $finalText .= "• Failed: " . number_format($result['failed']) . "\n";
            $finalText .= "• Campaign ID: " . $result['campaign_id'] . "\n\n";
            $finalText .= "📜 Check history for detailed results.";
            
            $this->telegram->editMessageText($chatId, $progressMessageId, $finalText, [
                'reply_markup' => json_encode(KeyboardBuilder::getBackToMenuKeyboard())
            ]);
            
        } catch (Exception $e) {
            $this->telegram->sendMessage($chatId, "❌ Error sending messages: " . $e->getMessage());
        }
    }
    
    /**
     * Show campaign history
     */
    private function showHistory($chatId, $messageId, $page = 1) {
        try {
            $history = $this->messageSender->getCampaignHistory($page);
            $text = $this->messageSender->formatCampaignHistory($history['campaigns']);
            
            if (!empty($history['campaigns'])) {
                $text .= "\n\n📄 Page " . $page . " of " . ceil($history['total_count'] / 10);
            }
            
            $keyboard = KeyboardBuilder::getHistoryMenu($page, $history['has_next']);
            
            $this->telegram->editMessageText($chatId, $messageId, $text, [
                'reply_markup' => json_encode($keyboard)
            ]);
        } catch (Exception $e) {
            $this->telegram->editMessageText($chatId, $messageId, 
                "❌ Error loading history: " . $e->getMessage());
        }
    }
}
?>