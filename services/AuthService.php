<?php

class AuthService
{
    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    public function login(string $username, string $password): ?string
    {
        $user = $this->users->findByUsername($username);
        if (!$user) {
            return '❗此帳號尚未註冊';
        }
        if (!password_verify($password, $user['password'])) {
            return '❗密碼錯誤';
        }

        $_SESSION['user'] = $username;

        return null;
    }

    public function register(string $username, string $password): ?string
    {
        if ($this->users->exists($username)) {
            return '⚠️ 此帳號已存在，請選擇其他帳號。';
        }

        $this->users->create(
            $username,
            password_hash($password, PASSWORD_DEFAULT),
            'img/avatar.png',
            '這人很懶沒留下任何訊息',
            '男性'
        );

        $_SESSION['user'] = $username;

        return null;
    }

    public function logout(): void
    {
        session_destroy();
    }
}
