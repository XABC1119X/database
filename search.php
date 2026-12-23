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
<body class="bg-light">
<div class="container py-4 d-flex">
<?php include 'partials/sidebar.php'; ?>
<div class="content flex-grow-1">
    <h5 class="fw-normal">🔍 使用者搜尋</h5>
    <form class="mb-3">
        <input name="q" class="form-control w-50 d-inline" placeholder="輸入使用者帳號" value="<?= htmlspecialchars($query) ?>">
        <button class="btn btn-dark mt-2">搜尋</button>
    </form>

    <?php if ($query !== ''): ?>
        <h6 class="mb-3 text-muted">搜尋結果：</h6>
        <?php if (empty($results)): ?>
            <p class="text-muted">找不到符合「<?= htmlspecialchars($query) ?>」的使用者</p>
        <?php else: ?>
            <?php foreach ($results as $row): ?>
                <?php $name = $row['username']; ?>
                <a href="profile.php?u=<?= urlencode($name) ?>" class="text-decoration-none text-dark">
                    <div class="d-flex align-items-center p-2 bg-white border rounded mb-2" style="max-width: 500px;">
                        <img src="<?= htmlspecialchars(S3Images::url($row['avatar'] ?? 'img/avatar.png')) ?>" width="40" height="40" class="rounded-circle me-3" style="object-fit: cover;">
                        <strong>@<?= htmlspecialchars($name) ?></strong> <?= reportBadge($row) ?>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
</div></div></body></html>
