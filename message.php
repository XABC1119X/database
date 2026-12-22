<?php
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$user = requireLogin();
$userService = new UserService();
$chatService = new ChatService();

$users = $userService->getAllUsers();
$chat_users = $chatService->getChatUserList($user);
$allowed_users = $chatService->getAllowedChatUsers($user);
$allowed_lookup = array_fill_keys($allowed_users, true);
?>
<!DOCTYPE html>
<html>
<head><?php include 'partials/head.php'; ?></head>
<body class="bg-light">
<div class="container py-4 d-flex">
<?php include 'partials/sidebar.php'; ?>
<div class="content flex-grow-1">
    <h5 class="fw-normal">💬 私訊</h5>
    <div class="alert alert-secondary small" style="max-width: 650px;">
        目前登入：<strong>@<?= htmlspecialchars($user) ?></strong><br>
           </div>

    <h6 class="mt-3">聊天室</h6>
    <?php if (empty($chat_users)): ?>
        <p class="text-muted">目前沒有聊天室。請先追蹤使用者，再開始聊天。</p>
    <?php else: ?>
        <?php foreach ($chat_users as $name): ?>
            <?php if (!isset($users[$name])) { continue; } ?>
            <a href="chat.php?u=<?= urlencode($name) ?>" class="text-decoration-none text-dark">
                <div class="d-flex align-items-center justify-content-between p-2 bg-white border rounded mb-2" style="max-width: 500px;">
                    <div class="d-flex align-items-center">
                        <img src="<?= htmlspecialchars(S3Images::url($users[$name]['avatar'] ?? 'img/avatar.png')) ?>" width="40" height="40" class="rounded-circle me-3" style="object-fit: cover;">
                        <div>
                            <strong>@<?= htmlspecialchars($name) ?></strong>
                            <div class="text-muted small"><?= isset($allowed_lookup[$name]) ? '可傳訊息' : '未追蹤，只能查看既有對話' ?></div>
                        </div>
                    </div>
                    <span class="btn btn-sm btn-outline-dark">開啟</span>
                </div>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>

    <h6 class="mt-4">你已追蹤的人</h6>
    <?php if (empty($allowed_users)): ?>
        <p class="text-muted">你還沒有追蹤任何人。若要聊天，請先到搜尋或個人頁追蹤帳號</p>
    <?php else: ?>
        <?php foreach ($allowed_users as $name): ?>
            <?php if ($name === $user || !isset($users[$name])) { continue; } ?>
            <a href="chat.php?u=<?= urlencode($name) ?>" class="text-decoration-none text-dark">
                <div class="d-flex align-items-center justify-content-between p-2 bg-white border rounded mb-2" style="max-width: 500px;">
                    <div class="d-flex align-items-center">
                        <img src="<?= htmlspecialchars(S3Images::url($users[$name]['avatar'] ?? 'img/avatar.png')) ?>" width="40" height="40" class="rounded-circle me-3" style="object-fit: cover;">
                        <strong>@<?= htmlspecialchars($name) ?></strong>
                    </div>
                    <span class="btn btn-sm btn-dark">傳訊息</span>
                </div>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div></div></body></html>
