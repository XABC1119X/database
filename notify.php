<?php
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$user = requireLogin();
$notificationService = new NotificationService();

$notifies = $notificationService->getNotifications($user);
$notificationService->markAllRead($user);
?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'partials/head.php'; ?>
</head>
<body>
<div class="app-shell app-page">
    <?php include 'partials/sidebar.php'; ?>
    <div class="content page-content page-notify">
        <header class="feed-header"><div class="feed-title"><span aria-hidden="true">❤️</span><h5><?= $pageTitles[$page] ?></h5></div></header>
        <?php if (empty($notifies)): ?>
            <p class="text-muted">目前沒有新通知</p>
        <?php else: ?>
            <?php foreach (array_reverse($notifies) as $n): ?>
                <div class="notification-row">
                    <div><?= htmlspecialchars($n['msg'] ?? '') ?></div>
                    <small class="text-muted"><?= htmlspecialchars($n['time'] ?? '') ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
