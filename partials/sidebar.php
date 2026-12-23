<?php
if (!isset($notificationService)) {
    require_once dirname(__DIR__) . '/bootstrap.php';
    $notificationService = new NotificationService();
}

$user = currentUser();
$hasNewNotify = $user ? $notificationService->hasUnread($user) : false;
?>
<nav class="sidebar" aria-label="主要選單">
    <h1 title="Threads Clone">⚔︎</h1>
    <ul>
        <?php
        $links = [
            'index.php' => ['🏠', '首頁'],
            'search.php' => ['🔍', '搜尋'],
            'new_post.php' => ['＋', '新增貼文'],
            'message.php' => ['💬', '訊息'],
            'notify.php' => ['❤️', '通知'],
        ];
        if ($user) {
            $links['profile.php'] = ['👤', '我的貼文'];
            $links['profile_edit.php'] = ['⚙️', '編輯檔案'];
            $links['logout.php'] = ['🚪', '登出'];
        } else {
            $links['login.php'] = ['👤', '登入 / 註冊'];
        }
        if ($page === 'chat.php' && !empty($other)) {
            $links['profile.php?u=' . urlencode($other)] = ['👤', '檢視使用者'];
        }
        foreach ($links as $href => [$icon, $label]):
            $active = $page === $href || ($page === 'chat.php' && $href === 'message.php');
            $compose = $href === 'new_post.php';
            $unread = $href === 'notify.php' && $hasNewNotify;
        ?>
            <li class="<?= $compose ? 'nav-compose' : '' ?><?= (in_array($href, ['profile_edit.php', 'logout.php'], true) || str_starts_with($href, 'profile.php?')) ? ' nav-secondary' : '' ?>">
                <a href="<?= $href ?>" <?= $active ? 'aria-current="page"' : '' ?>
                   aria-label="<?= $label ?><?= $unread ? '，有未讀通知' : '' ?>" title="<?= $label ?>"
                   <?php if ($compose): ?>class="primary-nav pop-button" data-target="#newPostModal"<?php endif; ?>>
                    <span class="nav-icon<?= $unread ? ' unread' : '' ?>" aria-hidden="true"><?= $icon ?></span>
                    <span class="nav-label"><?= $label ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
