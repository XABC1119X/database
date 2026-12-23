<?php
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$userService = new UserService();
$query = $_GET['q'] ?? '';
$results = $userService->searchUsers($query);
?>
<!DOCTYPE html>
<html>
<head><?php include 'partials/head.php'; ?></head>
<body>
<div class="app-shell app-page">
<?php include 'partials/sidebar.php'; ?>
<div class="content page-content page-search">
    <header class="feed-header"><div class="feed-title"><span aria-hidden="true">🔍</span><h5><?= $pageTitles[$page] ?></h5></div></header>
    <form class="search-form mb-3">
        <input aria-label="搜尋帳號" name="q" class="form-control" placeholder="輸入使用者帳號" value="<?= htmlspecialchars($query) ?>">
        <button class="thread-button dark">搜尋</button>
    </form>

    <?php if ($query !== ''): ?>
        <h6 class="mb-3 text-muted">搜尋結果：</h6>
        <?php if (empty($results)): ?>
            <p class="text-muted">找不到符合「<?= htmlspecialchars($query) ?>」的使用者</p>
        <?php else: ?>
            <?php foreach ($results as $row): ?>
                <?php $name = $row['username']; ?>
                <a href="profile.php?u=<?= urlencode($name) ?>" class="text-decoration-none text-dark">
                    <div class="d-flex align-items-center p-2 bg-white border rounded mb-2">
                        <img src="<?= htmlspecialchars(S3Images::url($row['avatar'] ?? 'img/avatar.png')) ?>" width="40" height="40" class="rounded-circle me-3" style="object-fit: cover;">
                        <strong>@<?= htmlspecialchars($name) ?></strong> <?= reportBadge($row) ?>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
</div></div></body></html>
