<?php

date_default_timezone_set('Asia/Taipei');

require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/dal/UserRepository.php';
require_once __DIR__ . '/dal/PostRepository.php';
require_once __DIR__ . '/dal/FollowRepository.php';
require_once __DIR__ . '/dal/NotificationRepository.php';
require_once __DIR__ . '/dal/ChatRepository.php';
require_once __DIR__ . '/services/UploadService.php';
require_once __DIR__ . '/services/AuthService.php';
require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/services/PostService.php';
require_once __DIR__ . '/services/FollowService.php';
require_once __DIR__ . '/services/NotificationService.php';
require_once __DIR__ . '/services/ChatService.php';

function currentUser(): ?string
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): string
{
    $user = currentUser();
    if (!$user) {
        header('Location: login.php');
        exit();
    }

    return $user;
}
