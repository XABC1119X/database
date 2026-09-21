<?php

class ChatRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function getConversation(string $userA, string $userB): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, sender AS `from`, receiver, text, created_at AS time
             FROM chat_messages
             WHERE (sender = ? AND receiver = ?) OR (sender = ? AND receiver = ?)
             ORDER BY id ASC'
        );
        $stmt->execute([$userA, $userB, $userB, $userA]);

        return $stmt->fetchAll();
    }

    public function getConversationAfterId(string $userA, string $userB, int $afterId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, sender AS `from`, receiver, text, created_at AS time
             FROM chat_messages
             WHERE ((sender = ? AND receiver = ?) OR (sender = ? AND receiver = ?))
               AND id > ?
             ORDER BY id ASC'
        );
        $stmt->execute([$userA, $userB, $userB, $userA, $afterId]);

        return $stmt->fetchAll();
    }

    public function sendMessage(string $sender, string $receiver, string $text): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO chat_messages (sender, receiver, text) VALUES (?, ?, ?)'
        );
        $stmt->execute([$sender, $receiver, $text]);

        return (int) $this->db->lastInsertId();
    }

    public function getChatPartners(string $username): array
    {
        $stmt = $this->db->prepare(
            'SELECT partner, MAX(last_id) AS last_id
             FROM (
                SELECT receiver AS partner, id AS last_id FROM chat_messages WHERE sender = ?
                UNION ALL
                SELECT sender AS partner, id AS last_id FROM chat_messages WHERE receiver = ?
             ) AS conversations
             GROUP BY partner
             ORDER BY last_id DESC, partner ASC'
        );
        $stmt->execute([$username, $username]);

        return array_column($stmt->fetchAll(), 'partner');
    }
}
