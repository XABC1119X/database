<?php

date_default_timezone_set('Asia/Taipei');

require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/partials/delete_button.php';
require_once __DIR__ . '/dal/UserRepository.php';
require_once __DIR__ . '/dal/ReportRepository.php';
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

function formToken(): string
{
    return hash_hmac('sha256', 'campus-form', session_id());
}

function validForm(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST' && session_id() !== ''
        && is_string($_POST['csrf'] ?? null) && hash_equals(formToken(), $_POST['csrf']);
}

function reportBadge(?array $account): string
{
    if (empty($account['flagged'])) return '';
    return '<span class="report-badge" title="依檢舉次數自動顯示，同一帳號可重複檢舉">此用戶不老實</span>';
}
