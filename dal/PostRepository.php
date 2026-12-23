<?php

class PostRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function findAllWithDetails(bool $topLevelOnly = true): array
    {
        $where = $topLevelOnly ? 'WHERE p.parent_id IS NULL' : '';
        $stmt = $this->db->query(
            "SELECT p.*,
                    (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = p.id) AS likes,
                    (SELECT COUNT(*) FROM posts r WHERE r.parent_id = p.id) AS reply_count
             FROM posts p
             {$where}
             ORDER BY p.created_at ASC, p.id ASC"
        );

        return $this->hydratePosts($stmt->fetchAll());
    }

    public function findTopLevelAfterId(int $afterId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*,
                    (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = p.id) AS likes,
                    (SELECT COUNT(*) FROM posts r WHERE r.parent_id = p.id) AS reply_count
             FROM posts p
             WHERE p.parent_id IS NULL AND p.id > ?
             ORDER BY p.id DESC'
        );
        $stmt->execute([$afterId]);

        return $this->hydratePosts($stmt->fetchAll());
    }

    public function findByUsername(string $username): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*,
                    (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = p.id) AS likes,
                    (SELECT COUNT(*) FROM posts r WHERE r.parent_id = p.id) AS reply_count
             FROM posts p
             WHERE p.username = ?
             ORDER BY p.created_at DESC, p.id DESC'
        );
        $stmt->execute([$username]);

        return $this->hydratePosts($stmt->fetchAll());
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM posts WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findByIdWithDetails(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*,
                    (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = p.id) AS likes,
                    (SELECT COUNT(*) FROM posts r WHERE r.parent_id = p.id) AS reply_count
             FROM posts p
             WHERE p.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return $this->hydratePost($row);
    }

    public function findReplies(int $parentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*,
                    (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = p.id) AS likes,
                    (SELECT COUNT(*) FROM posts r WHERE r.parent_id = p.id) AS reply_count
             FROM posts p
             WHERE p.parent_id = ?
             ORDER BY p.created_at ASC, p.id ASC'
        );
        $stmt->execute([$parentId]);

        return $this->hydratePosts($stmt->fetchAll());
    }

    public function create(string $username, string $message, string $image = '', ?int $parentId = null): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO posts (username, message, image, parent_id) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$username, $message, $image, $parentId]);

        return (int) $this->db->lastInsertId();
    }

    public function addLike(int $postId, string $username): bool
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO post_likes (post_id, username) VALUES (?, ?)'
            );
            $stmt->execute([$postId, $username]);

            return true;
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                return false;
            }
            throw $e;
        }
    }

    public function removeLike(int $postId, string $username): void
    {
        $stmt = $this->db->prepare('DELETE FROM post_likes WHERE post_id = ? AND username = ?');
        $stmt->execute([$postId, $username]);
    }

    public function hasLiked(int $postId, string $username): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM post_likes WHERE post_id = ? AND username = ?');
        $stmt->execute([$postId, $username]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * Legacy comment support. New thread-style replies use create(..., parentId).
     */
    public function addComment(int $postId, string $username, string $content): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO post_comments (post_id, username, content) VALUES (?, ?, ?)'
        );
        $stmt->execute([$postId, $username, $content]);
    }

    public function getLikeCount(int $postId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM post_likes WHERE post_id = ?');
        $stmt->execute([$postId]);

        return (int) $stmt->fetchColumn();
    }

    private function hydratePosts(array $posts): array
    {
        foreach ($posts as &$post) {
            $post = $this->hydratePost($post);
        }
        unset($post);

        return $posts;
    }

    private function hydratePost(array $post): array
    {
        $post['comments'] = $this->getComments((int) $post['id']);
        $post['replies'] = $this->findRepliesShallow((int) $post['id']);
        $post['user'] = $post['username'];
        $post['time'] = $post['created_at'];
        $post['likes'] = (int) ($post['likes'] ?? $this->getLikeCount((int) $post['id']));
        $post['reply_count'] = (int) ($post['reply_count'] ?? count($post['replies']));
        $post['is_reply'] = $post['parent_id'] !== null;

        return $post;
    }

    private function findRepliesShallow(int $parentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*,
                    (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id = p.id) AS likes,
                    (SELECT COUNT(*) FROM posts r WHERE r.parent_id = p.id) AS reply_count
             FROM posts p
             WHERE p.parent_id = ?
             ORDER BY p.created_at ASC, p.id ASC
             LIMIT 3'
        );
        $stmt->execute([$parentId]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['comments'] = $this->getComments((int) $row['id']);
            $row['replies'] = [];
            $row['user'] = $row['username'];
            $row['time'] = $row['created_at'];
            $row['likes'] = (int) $row['likes'];
            $row['reply_count'] = (int) $row['reply_count'];
            $row['is_reply'] = true;
        }
        unset($row);

        return $rows;
    }

    private function getComments(int $postId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, username, content FROM post_comments WHERE post_id = ? ORDER BY created_at ASC, id ASC'
        );
        $stmt->execute([$postId]);
        return $stmt->fetchAll();
    }

    public function deleteOwn(int $id, string $user, bool $legacy): bool
    {
        // fk_posts_parent cascades through replies, including other authors' replies.
        $sql = $legacy
            ? 'DELETE FROM post_comments WHERE id = ? AND username = ?'
            : 'DELETE FROM posts WHERE id = ? AND username = ?';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id, $user]);
        return $stmt->rowCount() === 1;
    }
}
