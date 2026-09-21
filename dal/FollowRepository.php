<?php

class FollowRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function isFollowing(string $follower, string $followee): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM follows WHERE follower = ? AND followee = ?'
        );
        $stmt->execute([$follower, $followee]);

        return (bool) $stmt->fetchColumn();
    }

    public function follow(string $follower, string $followee): bool
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO follows (follower, followee) VALUES (?, ?)'
            );
            $stmt->execute([$follower, $followee]);

            return true;
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                return false;
            }
            throw $e;
        }
    }

    public function unfollow(string $follower, string $followee): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM follows WHERE follower = ? AND followee = ?'
        );
        $stmt->execute([$follower, $followee]);
    }

    public function countFollowers(string $username): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM follows WHERE followee = ?'
        );
        $stmt->execute([$username]);

        return (int) $stmt->fetchColumn();
    }

    public function getFollowers(string $followee): array
    {
        $stmt = $this->db->prepare(
            'SELECT follower FROM follows WHERE followee = ? ORDER BY follower'
        );
        $stmt->execute([$followee]);

        return array_column($stmt->fetchAll(), 'follower');
    }

    public function getFollowing(string $follower): array
    {
        $stmt = $this->db->prepare(
            'SELECT followee FROM follows WHERE follower = ? ORDER BY followee'
        );
        $stmt->execute([$follower]);

        return array_column($stmt->fetchAll(), 'followee');
    }
}
