<?php
/**
 * Telegram Bot API wrapper class
 */

require_once 'config.php';

class TelegramBot {
    private $token;
    private $apiUrl;
    
    public function __construct($token = null) {
        $this->token = $token ?: BOT_TOKEN;
        $this->apiUrl = "https://api.telegram.org/bot" . $this->token . "/";
    }
    
    /**
     * Send HTTP request to Telegram API
     */
    private function sendRequest($method, $params = []) {
        $url = $this->apiUrl . $method;
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen(json_encode($params))
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL Error: " . $error);
        }
        
        if ($httpCode !== 200) {
            throw new Exception("HTTP Error: " . $httpCode);
        }
        
        $data = json_decode($response, true);
        
        if (!$data['ok']) {
            throw new Exception("Telegram API Error: " . ($data['description'] ?? 'Unknown error'));
        }
        
        return $data['result'];
    }
    
    /**
     * Get bot information
     */
    public function getMe() {
        return $this->sendRequest('getMe');
    }
    
    /**
     * Get updates from Telegram
     */
    public function getUpdates($offset = null, $limit = 100, $timeout = 0) {
        $params = [
            'limit' => $limit,
            'timeout' => $timeout
        ];
        
        if ($offset !== null) {
            $params['offset'] = $offset;
        }
        
        return $this->sendRequest('getUpdates', $params);
    }
    
    /**
     * Send message to chat
     */
    public function sendMessage($chatId, $text, $options = []) {
        $params = array_merge([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML'
        ], $options);
        
        return $this->sendRequest('sendMessage', $params);
    }
    
    /**
     * Edit message text
     */
    public function editMessageText($chatId, $messageId, $text, $options = []) {
        $params = array_merge([
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
            'parse_mode' => 'HTML'
        ], $options);
        
        return $this->sendRequest('editMessageText', $params);
    }
    
    /**
     * Answer callback query
     */
    public function answerCallbackQuery($callbackQueryId, $text = null, $showAlert = false) {
        $params = [
            'callback_query_id' => $callbackQueryId,
            'show_alert' => $showAlert
        ];
        
        if ($text !== null) {
            $params['text'] = $text;
        }
        
        return $this->sendRequest('answerCallbackQuery', $params);
    }
    
    /**
     * Get chat information
     */
    public function getChat($chatId) {
        return $this->sendRequest('getChat', ['chat_id' => $chatId]);
    }
    
    /**
     * Get chat administrators
     */
    public function getChatAdministrators($chatId) {
        return $this->sendRequest('getChatAdministrators', ['chat_id' => $chatId]);
    }
    
    /**
     * Leave chat
     */
    public function leaveChat($chatId) {
        return $this->sendRequest('leaveChat', ['chat_id' => $chatId]);
    }
    
    /**
     * Set webhook
     */
    public function setWebhook($url, $options = []) {
        $params = array_merge(['url' => $url], $options);
        return $this->sendRequest('setWebhook', $params);
    }
    
    /**
     * Delete webhook
     */
    public function deleteWebhook() {
        return $this->sendRequest('deleteWebhook');
    }
}
?>