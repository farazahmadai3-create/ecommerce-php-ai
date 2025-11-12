<?php
namespace App\Services;

class WhatsAppService
{
    private \PDO $db;

    public function __construct(\PDO $db)
    {
        $this->db = $db;
        $this->token = $_ENV['WHATSAPP_TOKEN'];
        $this->phoneId = $_ENV['WHATSAPP_PHONE_ID'];
    }

    public function sendMessage(string $phone, string $message): bool
    {
        $url = "https://graph.facebook.com/v19.0/{$this->phoneId}/messages";

        $payload = [
            "messaging_product" => "whatsapp",
            "to" => $phone,
            "type" => "text",
            "text" => [
                "preview_url" => false,
                "body" => $message
            ]
        ];

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                "Authorization: Bearer {$this->token}",
                "Content-Type: application/json"
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true
        ]);

        $resp = curl_exec($ch);
        $err  = curl_error($ch);

        curl_close($ch);
        error_log("WA SEND => status=$status, response=$resp, error=$err");

        if ($err) {
            error_log("WA Error: " . $err);
            return false;
        }

        return true;
    }
}
