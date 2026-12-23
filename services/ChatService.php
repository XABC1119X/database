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

    public function groups(string $user): array
    {
        return $this->chat->groups($user);
    }

    public function createGroup(string $user, string $name, array $members): int
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name, 'UTF-8') > 60) {
            throw new InvalidArgumentException('請輸入 1 到 60 字的群組名稱。');
        }
        $allowed = $this->getAllowedChatUsers($user);
        $selected = [$user];
        foreach ($members as $member) {
            if (!is_string($member) || !in_array($member, $allowed, true)) {
                throw new InvalidArgumentException('只能邀請已追蹤的人。');
            }
            if (!in_array($member, $selected, true)) $selected[] = $member;
        }
        if (count($selected) < 3) throw new InvalidArgumentException('請至少選擇兩位朋友。');
        return $this->chat->createGroup($name, $selected);
    }

    public function room(string $user, array $input): array
    {
        if (isset($input['g'])) {
            $id = filter_var($input['g'], FILTER_VALIDATE_INT);
            $group = $id > 0 ? ($this->chat->groups($user, $id)[0] ?? null) : null;
            if (!$group) throw new DomainException('無法存取此群組。');
            return ['group' => $id, 'other' => '', 'title' => $group['name'], 'can' => true];
        }
        $other = $input['u'] ?? '';
        $account = is_string($other) && $other !== '' ? (new UserService())->getUser($other) : null;
        $other = $account['username'] ?? '';
        if ($other === '' || $other === $user) {
            throw new DomainException('無法存取此聊天室。');
        }
        return ['group' => 0, 'other' => $other, 'title' => '@' . $other, 'can' => $this->canChat($user, $other)];
    }

    public function members(string $user, int $group): array
    {
        if (!$this->chat->groups($user, $group)) throw new DomainException('無法存取此群組。');
        return $this->chat->members($group);
    }

    public function recall(string $user, array $input): void
    {
        $room = $this->room($user, $input);
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id <= 0 || !$this->chat->recall($user, $room['other'], $room['group'], $id)) {
            throw new DomainException('訊息已收回或無法收回。');
        }
    }

    public function messages(string $user, array $room, int $after, bool $sync = false): array
    {
        $rows = $this->chat->messages($user, $room['other'], $room['group'], $after, $sync);
        foreach ($rows as &$row) {
            $row['recalled'] = $row['text'] === '' && $row['image'] === null;
            if ($row['image']) $row['image'] = S3Images::url($row['image']);
        }
        return $rows;
    }

    public function submit(string $user, array $input, array $file): int
    {
        $room = $this->room($user, $input);
        if (!$room['can']) throw new DomainException('請先追蹤對方。');
        $request = $input['request_id'] ?? '';
        if (!is_string($request) || !preg_match('/^[a-f0-9]{32}$/D', $request)) {
            throw new DomainException('請重新整理聊天室。');
        }
        $existing = $this->chat->existingMessage($user, $request);
        if ($existing !== null) return $existing;
        $text = trim($input['msg'] ?? '');
        if (strlen($text) > 65535) throw new DomainException('訊息太長。');
        try {
            $image = UploadService::saveImageFile($file, 'chat');
        } catch (RuntimeException $e) {
            throw new DomainException($e->getMessage());
        }
        if ($text === '' && $image === '') throw new DomainException('請輸入文字或選擇圖片。');
        return $this->chat->sendMessage($user, $room['group'] ? null : $room['other'],
            $text, $room['group'] ?: null, $image ?: null, $request);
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
