<?php
/**
 * Message sending system with rate limiting
 */

require_once 'database.php';
require_once 'telegram.php';
require_once 'config.php';

class MessageSender {
    private $db;
    private $telegram;
    private $rateLimitDelay;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->telegram = new TelegramBot();
        $this->rateLimitDelay = 1 / MESSAGES_PER_SECOND; // Delay between messages
    }
    
    /**
     * Create a new campaign
     */
    public function createCampaign($messageText) {
        try {
            $this->db->execute(
                "INSERT INTO campaigns (message_text, total_groups, successful_sends, failed_sends) VALUES (?, 0, 0, 0)",
                [$messageText]
            );
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            error_log("Error creating campaign: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Send message to all groups with rate limiting
     */
    public function sendToAllGroups($messageText, $progressCallback = null) {
        try {
            // Create campaign record
            $campaignId = $this->createCampaign($messageText);
            
            // Get all groups
            $groups = $this->db->fetchAll("SELECT chat_id, title FROM groups ORDER BY chat_id");
            $totalGroups = count($groups);
            
            // Update campaign with total groups
            $this->db->execute(
                "UPDATE campaigns SET total_groups = ? WHERE id = ?",
                [$totalGroups, $campaignId]
            );
            
            $successful = 0;
            $failed = 0;
            $processed = 0;
            
            // Process groups in batches
            $batches = array_chunk($groups, BATCH_SIZE);
            
            foreach ($batches as $batch) {
                foreach ($batch as $group) {
                    $processed++;
                    
                    try {
                        // Send message
                        $this->telegram->sendMessage($group['chat_id'], $messageText, [
                            'parse_mode' => 'HTML'
                        ]);
                        
                        $successful++;
                        
                        // Record success
                        $this->db->execute(
                            "INSERT INTO campaign_results (campaign_id, chat_id, status) VALUES (?, ?, 'success')",
                            [$campaignId, $group['chat_id']]
                        );
                        
                    } catch (Exception $e) {
                        $failed++;
                        
                        // Record failure
                        $this->db->execute(
                            "INSERT INTO campaign_results (campaign_id, chat_id, status, error_message) VALUES (?, ?, 'failed', ?)",
                            [$campaignId, $group['chat_id'], $e->getMessage()]
                        );
                        
                        error_log("Failed to send to group {$group['chat_id']}: " . $e->getMessage());
                    }
                    
                    // Rate limiting
                    usleep($this->rateLimitDelay * 1000000); // Convert to microseconds
                    
                    // Update progress
                    if ($progressCallback && is_callable($progressCallback)) {
                        $progressCallback($processed, $totalGroups, $successful, $failed);
                    }
                }
                
                // Small delay between batches
                sleep(1);
            }
            
            // Update campaign final results
            $this->db->execute(
                "UPDATE campaigns SET successful_sends = ?, failed_sends = ? WHERE id = ?",
                [$successful, $failed, $campaignId]
            );
            
            return [
                'campaign_id' => $campaignId,
                'total_groups' => $totalGroups,
                'successful' => $successful,
                'failed' => $failed,
                'processed' => $processed
            ];
            
        } catch (Exception $e) {
            error_log("Error in sendToAllGroups: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get campaign history
     */
    public function getCampaignHistory($page = 1, $limit = 10) {
        try {
            $offset = ($page - 1) * $limit;
            
            $campaigns = $this->db->fetchAll(
                "SELECT * FROM campaigns ORDER BY created_at DESC LIMIT ? OFFSET ?",
                [$limit, $offset]
            );
            
            // Check if there are more campaigns
            $totalCount = $this->db->fetchOne("SELECT COUNT(*) as count FROM campaigns")['count'];
            $hasNext = ($offset + $limit) < $totalCount;
            
            return [
                'campaigns' => $campaigns,
                'has_next' => $hasNext,
                'current_page' => $page,
                'total_count' => $totalCount
            ];
        } catch (Exception $e) {
            error_log("Error getting campaign history: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Get campaign details
     */
    public function getCampaignDetails($campaignId) {
        try {
            $campaign = $this->db->fetchOne(
                "SELECT * FROM campaigns WHERE id = ?",
                [$campaignId]
            );
            
            if (!$campaign) {
                return null;
            }
            
            // Get detailed results
            $results = $this->db->fetchAll(
                "SELECT * FROM campaign_results WHERE campaign_id = ? ORDER BY sent_at DESC",
                [$campaignId]
            );
            
            $campaign['results'] = $results;
            
            return $campaign;
        } catch (Exception $e) {
            error_log("Error getting campaign details: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Format campaign history for display
     */
    public function formatCampaignHistory($campaigns) {
        if (empty($campaigns)) {
            return "📜 <b>Campaign History</b>\n\nNo campaigns found.";
        }
        
        $text = "📜 <b>Campaign History</b>\n\n";
        
        foreach ($campaigns as $campaign) {
            $successRate = $campaign['total_groups'] > 0 
                ? round(($campaign['successful_sends'] / $campaign['total_groups']) * 100, 1)
                : 0;
            
            $text .= "📅 <b>" . date('Y-m-d H:i', strtotime($campaign['created_at'])) . "</b>\n";
            $text .= "📝 " . substr($campaign['message_text'], 0, 50) . (strlen($campaign['message_text']) > 50 ? "..." : "") . "\n";
            $text .= "📊 " . number_format($campaign['successful_sends']) . "/" . number_format($campaign['total_groups']) . " sent (" . $successRate . "%)\n";
            $text .= "❌ " . number_format($campaign['failed_sends']) . " failed\n\n";
        }
        
        return $text;
    }
    
    /**
     * Format sending progress
     */
    public function formatProgress($processed, $total, $successful, $failed) {
        $percentage = $total > 0 ? round(($processed / $total) * 100, 1) : 0;
        
        $text = "📤 <b>Sending Messages...</b>\n\n";
        $text .= "📊 Progress: " . number_format($processed) . "/" . number_format($total) . " (" . $percentage . "%)\n";
        $text .= "✅ Successful: " . number_format($successful) . "\n";
        $text .= "❌ Failed: " . number_format($failed) . "\n\n";
        
        // Create progress bar
        $barLength = 20;
        $filledLength = round(($percentage / 100) * $barLength);
        $bar = str_repeat('█', $filledLength) . str_repeat('░', $barLength - $filledLength);
        $text .= "[" . $bar . "] " . $percentage . "%";
        
        return $text;
    }
}
?>