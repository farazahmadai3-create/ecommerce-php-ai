<?php

namespace App\Services;

use PDO;

class NotificationService
{
    protected PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function unreadCount(int $userId): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM notifications 
            WHERE user_id = :uid AND is_read = 0
        ");
        $stmt->execute(['uid' => $userId]);

        return (int)$stmt->fetchColumn();
    }

    public function list(int $userId): array
    {
        $stmt = $this->db->prepare("
            SELECT id, title, message, is_read, created_at
            FROM notifications
            WHERE user_id = :uid
            ORDER BY id DESC
        ");
        $stmt->execute(['uid' => $userId]);

        return $stmt->fetchAll();
    }

    public function markRead(int $id)
    {
        $stmt = $this->db->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }
}
