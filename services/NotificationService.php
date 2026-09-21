<?php

class NotificationService
{
    private NotificationRepository $notifications;

    public function __construct()
    {
        $this->notifications = new NotificationRepository();
    }

    public function getNotifications(string $username): array
    {
        return $this->notifications->findByRecipient($username);
    }

    public function hasUnread(string $username): bool
    {
        return $this->notifications->hasUnread($username);
    }

    public function markAllRead(string $username): void
    {
        $this->notifications->markAllRead($username);
    }
}
