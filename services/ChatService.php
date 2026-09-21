<?php

class ChatService
{
    private ChatRepository $chat;
    private FollowRepository $follows;

    public function __construct()
    {
        $this->chat = new ChatRepository();
        $this->follows = new FollowRepository();
    }

    public function getConversation(string $user, string $other): array
    {
        return $this->chat->getConversation($user, $other);
    }

    public function getConversationAfterId(string $user, string $other, int $afterId): array
    {
        return $this->chat->getConversationAfterId($user, $other, $afterId);
    }

    public function canChat(string $sender, string $receiver): bool
    {
        return $sender !== $receiver && $this->follows->isFollowing($sender, $receiver);
    }

    public function sendMessage(string $sender, string $receiver, string $text): int
    {
        $text = trim($text);
        if ($text === '' || !$this->canChat($sender, $receiver)) {
            return 0;
        }

        return $this->chat->sendMessage($sender, $receiver, $text);
    }

    public function getChatUserList(string $username): array
    {
        $partners = [];
        foreach ($this->follows->getFollowing($username) as $followed) {
            $partners[$followed] = true;
        }
        foreach ($this->chat->getChatPartners($username) as $partner) {
            $partners[$partner] = true;
        }
        ksort($partners);

        return array_keys($partners);
    }

    public function getAllowedChatUsers(string $username): array
    {
        return $this->follows->getFollowing($username);
    }

    public function isFollowing(string $follower, string $followee): bool
    {
        return $this->follows->isFollowing($follower, $followee);
    }
}
