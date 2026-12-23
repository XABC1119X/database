<?php

class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function findAll(): array
    {
        $stmt = $this->db->query('SELECT u.username, u.avatar, u.bio, u.gender, s.flagged
            FROM users u LEFT JOIN report_state s ON s.username = u.username ORDER BY u.username');
        $rows = $stmt->fetchAll();
        $users = [];
        foreach ($rows as $row) {
            $users[$row['username']] = $row;
        }

        return $users;
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare('SELECT u.*, COALESCE(s.report_round, 1) AS report_round, COALESCE(s.flagged, 0) AS flagged
            FROM users u LEFT JOIN report_state s ON s.username = u.username WHERE u.username = ?');
        $stmt->execute([$username]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function exists(string $username): bool
    {
        return $this->findByUsername($username) !== null;
    }

    public function create(string $username, string $passwordHash, string $avatar, string $bio, string $gender): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, password, avatar, bio, gender) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$username, $passwordHash, $avatar, $bio, $gender]);
    }

    public function updateProfile(string $username, string $avatar, string $bio, string $gender): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET avatar = ?, bio = ?, gender = ? WHERE username = ?'
        );
        $stmt->execute([$avatar, $bio, $gender, $username]);
    }

    public function searchByUsername(string $query): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.username, u.avatar, u.bio, u.gender, s.flagged
             FROM users u LEFT JOIN report_state s ON s.username = u.username
             WHERE u.username LIKE ? ORDER BY u.username'
        );
        $stmt->execute(['%' . $query . '%']);

        return $stmt->fetchAll();
    }
}
