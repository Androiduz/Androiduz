<?php
/**
 * Group management class
 */

require_once 'database.php';
require_once 'telegram.php';
require_once 'keyboard.php';

class GroupManager {
    private $db;
    private $telegram;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->telegram = new TelegramBot();
    }
    
    /**
     * Register a new group
     */
    public function registerGroup($chatId, $title = null, $isAdmin = false) {
        try {
            // Check if group already exists
            $existing = $this->db->fetchOne(
                "SELECT chat_id FROM groups WHERE chat_id = ?",
                [$chatId]
            );
            
            if ($existing) {
                // Update existing group info
                $this->db->execute(
                    "UPDATE groups SET title = ?, is_admin = ?, updated_at = CURRENT_TIMESTAMP WHERE chat_id = ?",
                    [$title, $isAdmin ? 1 : 0, $chatId]
                );
                return false; // Group already existed
            } else {
                // Insert new group
                $this->db->execute(
                    "INSERT INTO groups (chat_id, title, is_admin) VALUES (?, ?, ?)",
                    [$chatId, $title, $isAdmin ? 1 : 0]
                );
                return true; // New group registered
            }
        } catch (Exception $e) {
            error_log("Error registering group: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Check if bot is admin in group
     */
    public function checkAdminStatus($chatId) {
        try {
            $admins = $this->telegram->getChatAdministrators($chatId);
            $botUsername = BOT_USERNAME;
            
            foreach ($admins as $admin) {
                if (isset($admin['user']['username']) && $admin['user']['username'] === $botUsername) {
                    return true;
                }
            }
            
            return false;
        } catch (Exception $e) {
            error_log("Error checking admin status: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send welcome message to group
     */
    public function sendWelcomeMessage($chatId) {
        $welcomeText = "🎉 <b>Welcome to the Professional Bot Network!</b>\n\n" .
                      "🤖 I'm your dedicated assistant, ready to help manage your group efficiently.\n\n" .
                      "✨ <b>What I can do:</b>\n" .
                      "• 📊 Provide detailed statistics\n" .
                      "• 📢 Send important announcements\n" .
                      "• 🛡️ Help with group management\n" .
                      "• 📈 Monitor group activity\n\n" .
                      "💡 <i>For admin features, please contact the bot administrator.</i>\n\n" .
                      "🚀 <b>Let's make this group amazing together!</b>";
        
        try {
            $this->telegram->sendMessage($chatId, $welcomeText, [
                'reply_markup' => json_encode(KeyboardBuilder::getBackToMenuKeyboard())
            ]);
            return true;
        } catch (Exception $e) {
            error_log("Error sending welcome message: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get group statistics
     */
    public function getStatistics() {
        try {
            $stats = [];
            
            // Total groups
            $result = $this->db->fetchOne("SELECT COUNT(*) as total FROM groups");
            $stats['total_groups'] = $result['total'];
            
            // Admin groups
            $result = $this->db->fetchOne("SELECT COUNT(*) as admin_count FROM groups WHERE is_admin = 1");
            $stats['admin_groups'] = $result['admin_count'];
            
            // Non-admin groups
            $stats['non_admin_groups'] = $stats['total_groups'] - $stats['admin_groups'];
            
            // Groups added today
            $result = $this->db->fetchOne(
                "SELECT COUNT(*) as today FROM groups WHERE DATE(created_at) = CURDATE()"
            );
            $stats['today'] = $result['today'];
            
            // Groups added this week
            $result = $this->db->fetchOne(
                "SELECT COUNT(*) as week FROM groups WHERE YEARWEEK(created_at) = YEARWEEK(NOW())"
            );
            $stats['this_week'] = $result['week'];
            
            // Groups added this month
            $result = $this->db->fetchOne(
                "SELECT COUNT(*) as month FROM groups WHERE YEAR(created_at) = YEAR(NOW()) AND MONTH(created_at) = MONTH(NOW())"
            );
            $stats['this_month'] = $result['month'];
            
            return $stats;
        } catch (Exception $e) {
            error_log("Error getting statistics: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get all groups for message sending
     */
    public function getAllGroups() {
        try {
            return $this->db->fetchAll("SELECT chat_id, title, is_admin FROM groups ORDER BY chat_id");
        } catch (Exception $e) {
            error_log("Error getting all groups: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get groups count
     */
    public function getGroupsCount() {
        try {
            $result = $this->db->fetchOne("SELECT COUNT(*) as count FROM groups");
            return $result['count'];
        } catch (Exception $e) {
            error_log("Error getting groups count: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Format statistics for display
     */
    public function formatStatistics($stats) {
        $text = "📊 <b>Group Statistics</b>\n\n";
        $text .= "📈 <b>Total Groups:</b> " . number_format($stats['total_groups']) . "\n";
        $text .= "👑 <b>Admin Groups:</b> " . number_format($stats['admin_groups']) . "\n";
        $text .= "👥 <b>Non-Admin Groups:</b> " . number_format($stats['non_admin_groups']) . "\n\n";
        $text .= "📅 <b>Recent Activity:</b>\n";
        $text .= "• Today: " . number_format($stats['today']) . " groups\n";
        $text .= "• This Week: " . number_format($stats['this_week']) . " groups\n";
        $text .= "• This Month: " . number_format($stats['this_month']) . " groups\n\n";
        $text .= "🕐 <i>Last updated: " . date('Y-m-d H:i:s T') . "</i>";
        
        return $text;
    }
}
?>