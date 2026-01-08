<?php
namespace Core;

class TelegramBot {
    private $token;
    private $apiUrl = 'https://api.telegram.org/bot';
    
    public function __construct($token) {
        $this->token = $token;
        $this->apiUrl .= $token . '/';
    }
    
    public function sendMessage($chatId, $message, $replyMarkup = null) {
        $data = [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'HTML'
        ];
        
        if ($replyMarkup) {
            $data['reply_markup'] = json_encode($replyMarkup);
        }
        
        return $this->request('sendMessage', $data);
    }
    
    public function sendReminder($chatId, $reminderType, $message) {
        $keyboard = $this->getReminderKeyboard($reminderType);
        return $this->sendMessage($chatId, $message, $keyboard);
    }
    
    private function getReminderKeyboard($type) {
        switch($type) {
            case 'workout':
                return [
                    'inline_keyboard' => [
                        [
                            ['text' => '✅ Выполнил(а)', 'callback_data' => 'workout_done'],
                            ['text' => '⏰ Отложить на 1 час', 'callback_data' => 'workout_postpone_1']
                        ]
                    ]
                ];
            case 'nutrition':
                return [
                    'inline_keyboard' => [
                        [
                            ['text' => '✅ Поел(а)', 'callback_data' => 'meal_eaten'],
                            ['text' => '⏰ Напомнить позже', 'callback_data' => 'meal_remind_later']
                        ]
                    ]
                ];
            case 'water':
                return [
                    'inline_keyboard' => [
                        [
                            ['text' => '💧 Выпил 250мл', 'callback_data' => 'water_250'],
                            ['text' => '💧 Выпил 500мл', 'callback_data' => 'water_500']
                        ]
                    ]
                ];
            default:
                return null;
        }
    }
    
    public function setWebhook($url) {
        return $this->request('setWebhook', ['url' => $url]);
    }
    
    public function deleteWebhook() {
        return $this->request('deleteWebhook');
    }
    
    private function request($method, $data = []) {
        $url = $this->apiUrl . $method;
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return json_decode($response, true);
    }
}
?>