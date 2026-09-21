<?php

class PostService
{
    private PostRepository $posts;
    private FollowRepository $follows;
    private NotificationRepository $notifications;

    public function __construct()
    {
        $this->posts = new PostRepository();
        $this->follows = new FollowRepository();
        $this->notifications = new NotificationRepository();
    }

    public function getAllPosts(): array
    {
        return $this->posts->findAllWithDetails(true);
    }

    public function getPostsAfterId(int $afterId): array
    {
        return $this->posts->findTopLevelAfterId($afterId);
    }

    public function getUserPosts(string $username): array
    {
        return $this->posts->findByUsername($username);
    }

    public function getThread(int $postId): ?array
    {
        $post = $this->posts->findByIdWithDetails($postId);
        if (!$post) {
            return null;
        }

        return [
            'post' => $post,
            'replies' => $this->posts->findReplies($postId),
        ];
    }

    public function createPost(string $username, string $message, string $image): ?int
    {
        $message = trim($message);
        $image = trim($image);
        if ($message === '' && $image === '') {
            return null;
        }

        $postId = $this->posts->create($username, $message, $image, null);

        foreach ($this->follows->getFollowers($username) as $follower) {
            if ($follower === $username) {
                continue;
            }
            $this->notifications->create(
                $follower,
                'follow_post',
                $username,
                "@{$username} 發布了新貼文"
            );
        }

        return $postId;
    }

    public function replyToPost(int $postId, string $username, string $message, string $image = ''): ?int
    {
        $message = trim($message);
        $image = trim($image);
        if ($message === '' && $image === '') {
            return null;
        }

        $parent = $this->posts->findById($postId);
        if (!$parent) {
            return null;
        }

        $replyId = $this->posts->create($username, $message, $image, $postId);

        $author = $parent['username'];
        if ($author !== $username) {
            $this->notifications->create(
                $author,
                'comment',
                $username,
                "@{$username} 回覆了你的貼文：{$message}"
            );
        }

        return $replyId;
    }

    public function likePost(int $postId, string $username): void
    {
        $post = $this->posts->findById($postId);
        if (!$post) {
            return;
        }

        if ($this->posts->hasLiked($postId, $username)) {
            $this->posts->removeLike($postId, $username);
            return;
        }

        if (!$this->posts->addLike($postId, $username)) {
            return;
        }

        $author = $post['username'];
        if ($author !== $username) {
            $this->notifications->create(
                $author,
                'like',
                $username,
                "@{$username} 對你的貼文按了讚"
            );
        }
    }

    /**
     * Backward-compatible method name used by old forms.
     */
    public function commentPost(int $postId, string $username, string $comment): void
    {
        $this->replyToPost($postId, $username, $comment);
    }
}
