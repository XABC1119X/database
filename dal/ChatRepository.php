<?php

class ChatRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function groups(string $user, ?int $id = null): array
    {
        $sql = 'SELECT g.id, g.name FROM chat_groups g JOIN chat_members m ON g.id = m.group_id
                WHERE m.username = ?';
        $stmt = $this->db->prepare($sql . ($id === null ? ' ORDER BY g.id DESC' : ' AND g.id = ?'));
        $stmt->execute($id === null ? [$user] : [$user, $id]);
        return $stmt->fetchAll();
    }

    public function members(int $id): array
    {
        $stmt = $this->db->prepare('SELECT username FROM chat_members WHERE group_id = ? ORDER BY username');
        $stmt->execute([$id]);
        return array_column($stmt->fetchAll(), 'username');
    }

    public function existingMessage(string $sender, string $request): ?int
    {
        $stmt = $this->db->prepare('SELECT id FROM chat_messages WHERE sender = ? AND request_id = ?');
        $stmt->execute([$sender, $request]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    public function createGroup(string $name, array $members): int
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO chat_groups (name) VALUES (?)')->execute([$name]);
            $id = (int)$this->db->lastInsertId();
            $insert = $this->db->prepare('INSERT INTO chat_members (group_id, username) VALUES (?, ?)');
            foreach ($members as $member) {
                $insert->execute([$id, $member]);
            }
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function recall(string $sender, string $other, int $group, int $id): bool
    {
        // Empty text with no attachment is reserved for recalled messages.
        // Keep request_id so a delayed retry cannot recreate the message.
        $scope = $group
            ? 'group_id = ? AND EXISTS (SELECT 1 FROM chat_members WHERE group_id = ? AND username = ?)'
            : 'group_id IS NULL AND receiver = ?';
        $stmt = $this->db->prepare("UPDATE chat_messages SET text = '', image = NULL
            WHERE id = ? AND sender = ? AND $scope AND (LENGTH(text) > 0 OR image IS NOT NULL)");
        $stmt->execute($group ? [$id, $sender, $group, $group, $sender] : [$id, $sender, $other]);
        return $stmt->rowCount() === 1;
    }

    public function messages(string $user, string $other, int $group, int $after, bool $sync = false): array
    {
        $scope = $group
            ? 'group_id = ? AND EXISTS (SELECT 1 FROM chat_members WHERE group_id = ? AND username = ?)'
            : 'group_id IS NULL AND ((sender = ? AND receiver = ?) OR (sender = ? AND receiver = ?))';
        // A recall changes an existing row, so an ID cursor alone would miss it.
        $changes = $sync && $after > 0 ? " OR (LENGTH(text) = 0 AND image IS NULL)" : '';
        $stmt = $this->db->prepare("SELECT id, sender AS `from`, text, image, created_at AS time
            FROM chat_messages WHERE $scope AND (id > ?$changes) ORDER BY id");
        $stmt->execute($group ? [$group, $group, $user, $after] : [$user, $other, $other, $user, $after]);
        return $stmt->fetchAll();
    }

    public function sendMessage(string $sender, ?string $receiver, string $text,
                                ?int $group = null, ?string $image = null, ?string $request = null): int
    {
        $stmt = $this->db->prepare('INSERT INTO chat_messages
            (sender, receiver, text, group_id, image, request_id) VALUES (?, ?, ?, ?, ?, ?)');
        try {
            $stmt->execute([$sender, $receiver, $text, $group, $image, $request]);
        } catch (PDOException $e) {
            // Concurrent retries can both pass the pre-upload check.
            if ($request !== null && $e->getCode() === '23000') {
                $existing = $this->existingMessage($sender, $request);
                if ($existing !== null) return $existing;
            }
            throw $e;
        }
        return (int)$this->db->lastInsertId();
    }

    public function getChatPartners(string $username): array
    {
        $stmt = $this->db->prepare(
            'SELECT partner, MAX(last_id) AS last_id
             FROM (
                SELECT receiver AS partner, id AS last_id FROM chat_messages WHERE group_id IS NULL AND sender = ?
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
