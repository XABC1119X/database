<?php

class UserService
{
    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    public function getAllUsers(): array
    {
        return $this->users->findAll();
    }

    public function getUser(string $username): ?array
    {
        return $this->users->findByUsername($username);
    }

    public function userExists(string $username): bool
    {
        return $this->users->exists($username);
    }

    public function updateProfile(string $username, string $avatar, string $bio, string $gender): void
    {
        $this->users->updateProfile(
            $username,
            $avatar ?: 'img/avatar.png',
            $bio,
            $gender
        );
    }

    public function searchUsers(string $query): array
    {
        if (trim($query) === '') {
            return [];
        }

        return $this->users->searchByUsername($query);
    }
}
