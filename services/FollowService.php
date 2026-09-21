<?php

class FollowService
{
    private FollowRepository $follows;
    private NotificationRepository $notifications;

    public function __construct()
    {
        $this->follows = new FollowRepository();
        $this->notifications = new NotificationRepository();
    }

    public function isFollowing(string $follower, string $followee): bool
    {
        return $this->follows->isFollowing($follower, $followee);
    }

    public function follow(string $follower, string $followee): void
    {
        if ($follower === $followee) {
            return;
        }

        if ($this->follows->follow($follower, $followee)) {
            $this->notifications->create(
                $followee,
                'follow',
                $follower,
                "@{$follower} 開始追蹤你"
            );
        }
    }

    public function unfollow(string $follower, string $followee): void
    {
        $this->follows->unfollow($follower, $followee);
    }

    public function getFollowerCount(string $username): int
    {
        return $this->follows->countFollowers($username);
    }

    public function getFollowers(string $followee): array
    {
        return $this->follows->getFollowers($followee);
    }

    public function getFollowing(string $follower): array
    {
        return $this->follows->getFollowing($follower);
    }
}
