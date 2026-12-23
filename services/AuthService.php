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

        $this->signIn($user['username']);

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

        $this->signIn($username);

        return null;
    }

    private function signIn(string $username): void
    {
        try {
            if (!session_regenerate_id(true)) throw new RuntimeException('Session rotation failed');
            $_SESSION['user'] = $username;
            if (!session_write_close()) throw new RuntimeException('Session write failed');
        } catch (Throwable $e) {
            sessionUnavailable($e);
        }
    }

    public function logout(): void
    {
        try {
            $_SESSION = [];
            if (!session_destroy()) throw new RuntimeException('Cannot remove session');
            $params = session_get_cookie_params();
            unset($params['lifetime']);
            setcookie(session_name(), '', $params + ['expires' => time() - 3600]);
        } catch (Throwable $e) {
            sessionUnavailable($e);
        }
    }
}
