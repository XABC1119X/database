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
<body class="bg-light">
<div class="container py-4 d-flex">
    <?php include 'partials/sidebar.php'; ?>
    <div class="content flex-grow-1">
        <h5 class="fw-normal">❤️ 通知中心</h5>
        <?php if (empty($notifies)): ?>
            <p class="text-muted">目前沒有新通知</p>
        <?php else: ?>
            <?php foreach (array_reverse($notifies) as $n): ?>
                <div class="alert alert-light border d-flex justify-content-between">
                    <div><?= htmlspecialchars($n['msg'] ?? '') ?></div>
                    <small class="text-muted"><?= htmlspecialchars($n['time'] ?? '') ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
