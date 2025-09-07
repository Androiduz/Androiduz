<?php
/**
 * Inline keyboard builder class
 */

class KeyboardBuilder {
    
    /**
     * Create main admin menu keyboard
     */
    public static function getMainMenu() {
        return [
            'inline_keyboard' => [
                [
                    ['text' => '📊 Statistics', 'callback_data' => 'stats'],
                    ['text' => '✉️ Send Message', 'callback_data' => 'send_message']
                ],
                [
                    ['text' => '📜 History', 'callback_data' => 'history']
                ]
            ]
        ];
    }
    
    /**
     * Create statistics keyboard
     */
    public static function getStatsMenu() {
        return [
            'inline_keyboard' => [
                [
                    ['text' => '🔄 Refresh', 'callback_data' => 'stats'],
                    ['text' => '📊 Detailed Stats', 'callback_data' => 'detailed_stats']
                ],
                [
                    ['text' => '🔙 Back to Menu', 'callback_data' => 'main_menu']
                ]
            ]
        ];
    }
    
    /**
     * Create message sending keyboard
     */
    public static function getSendMessageMenu() {
        return [
            'inline_keyboard' => [
                [
                    ['text' => '📝 Compose Message', 'callback_data' => 'compose_message']
                ],
                [
                    ['text' => '🔙 Back to Menu', 'callback_data' => 'main_menu']
                ]
            ]
        ];
    }
    
    /**
     * Create history keyboard
     */
    public static function getHistoryMenu($page = 1, $hasNext = false) {
        $keyboard = [];
        
        if ($page > 1) {
            $keyboard[] = [['text' => '⬅️ Previous', 'callback_data' => 'history_page_' . ($page - 1)]];
        }
        
        if ($hasNext) {
            $keyboard[] = [['text' => '➡️ Next', 'callback_data' => 'history_page_' . ($page + 1)]];
        }
        
        $keyboard[] = [['text' => '🔙 Back to Menu', 'callback_data' => 'main_menu']];
        
        return ['inline_keyboard' => $keyboard];
    }
    
    /**
     * Create confirmation keyboard for message sending
     */
    public static function getConfirmationKeyboard($messageId) {
        return [
            'inline_keyboard' => [
                [
                    ['text' => '✅ Send to All Groups', 'callback_data' => 'confirm_send_' . $messageId],
                    ['text' => '❌ Cancel', 'callback_data' => 'cancel_send']
                ]
            ]
        ];
    }
    
    /**
     * Create cancel keyboard
     */
    public static function getCancelKeyboard() {
        return [
            'inline_keyboard' => [
                [
                    ['text' => '❌ Cancel', 'callback_data' => 'cancel_send']
                ]
            ]
        ];
    }
    
    /**
     * Create back to menu keyboard
     */
    public static function getBackToMenuKeyboard() {
        return [
            'inline_keyboard' => [
                [
                    ['text' => '🔙 Back to Menu', 'callback_data' => 'main_menu']
                ]
            ]
        ];
    }
}
?>