<?php
if (!isset($notificationService)) {
    require_once dirname(__DIR__) . '/bootstrap.php';
    $notificationService = new NotificationService();
}

$is_self = !isset($_GET['u']) || $_GET['u'] === (currentUser() ?? null);
$user = currentUser();
$hasNewNotify = $user ? $notificationService->hasUnread($user) : false;
?>
<nav class="sidebar" aria-label="主要選單">
    <ul>
        <h1 title="Threads Clone">⚔︎</h1>
        <li><a href="index.php"><span class="nav-icon">🏠</span><span class="nav-label">首頁</span></a></li>
        <?php if ($user): ?>
            <?php if ($is_self): ?>
                <li><a href="profile.php"><span class="nav-icon">👤</span><span class="nav-label">我的貼文</span></a></li>
                <li><a href="profile_edit.php"><span class="nav-icon">⚙️</span><span class="nav-label">編輯檔案</span></a></li>
            <?php else: ?>
                <li><a href="profile.php?u=<?= htmlspecialchars($_GET['u']) ?>"><span class="nav-icon">👤</span><span class="nav-label">檢視使用者</span></a></li>
            <?php endif; ?>
        <?php else: ?>
            <li><a href="login.php"><span class="nav-icon">👤</span><span class="nav-label">登入 / 註冊</span></a></li>
        <?php endif; ?>
        <li><a href="search.php"><span class="nav-icon">🔍</span><span class="nav-label">搜尋</span></a></li>
        <li><a href="message.php"><span class="nav-icon">💬</span><span class="nav-label">訊息</span></a></li>
        <li>
            <a href="notify.php">
                <span class="nav-icon">❤️</span>
                <span class="nav-label">通知<?= $hasNewNotify ? " <strong style='color:#ff2d55'>●</strong>" : "" ?></span>
            </a>
        </li>
        <?php if ($user): ?>
            <li><a href="logout.php"><span class="nav-icon">🚪</span><span class="nav-label">登出</span></a></li>
        <?php endif; ?>
        <li><a href="new_post.php" class="primary-nav pop-button" data-target="#newPostModal" role="button"><span class="nav-icon">＋</span><span class="nav-label">新增貼文</span></a></li>
    </ul>
</nav>
