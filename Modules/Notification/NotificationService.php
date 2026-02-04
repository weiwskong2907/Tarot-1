<?php

namespace Modules\Notification;

use Core\Database;
use Exception;

class NotificationService
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    public function create($userId, $type, $title, $message)
    {
        $stmt = $this->pdo->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $type, $title, $message]);
        
        // Stub for Email Sending
        $this->sendEmailStub($userId, $title, $message);
    }
    
    public function getUnread($userId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
    
    public function markAsRead($notificationId, $userId)
    {
        $stmt = $this->pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notificationId, $userId]);
    }

    private function sendEmailStub($userId, $subject, $body)
    {
        // In real app, look up user email and use mail() or SMTP
        // error_log("Sending Email to User $userId: $subject");
    }
}
