<?php

class NotificationRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function create(string $recipient, string $type, string $fromUser, string $message): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO notifications (recipient, type, from_user, message) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$recipient, $type, $fromUser, $message]);
    }

    public function findByRecipient(string $recipient): array
    {
        $stmt = $this->db->prepare(
            'SELECT *, from_user AS `from`, message AS msg, created_at AS time, is_read AS `read`
             FROM notifications
             WHERE recipient = ?
             ORDER BY created_at ASC'
        );
        $stmt->execute([$recipient]);

        return $stmt->fetchAll();
    }

    public function hasUnread(string $recipient): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM notifications WHERE recipient = ? AND is_read = 0 LIMIT 1'
        );
        $stmt->execute([$recipient]);

        return (bool) $stmt->fetchColumn();
    }

    public function markAllRead(string $recipient): void
    {
        $stmt = $this->db->prepare(
            'UPDATE notifications SET is_read = 1 WHERE recipient = ?'
        );
        $stmt->execute([$recipient]);
    }
}
