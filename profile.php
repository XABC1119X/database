<?php
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$userService = new UserService();
$followService = new FollowService();
$postService = new PostService();

$viewer = currentUser();
$target = $_GET['u'] ?? $viewer;

if (!$target || !$userService->userExists($target)) {
    echo "<script>alert('使用者不存在'); location.href='index.php';</script>";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $viewer && $target !== $viewer) {
    $action = $_POST['action'] ?? '';
    if ($action === 'follow') {
        $followService->follow($viewer, $target);
    } elseif ($action === 'unfollow') {
        $followService->unfollow($viewer, $target);
    }
    header('Location: profile.php?u=' . urlencode($target));
    exit();
}

$info = $userService->getUser($target);
$avatar = $info['avatar'] ?? 'img/avatar.png';
$bio = $info['bio'] ?? '這人很懶沒留下任何訊息';
$gender = $info['gender'] ?? '未指定';

$is_self = $target === $viewer;
$is_following = $viewer && $followService->isFollowing($viewer, $target);
$fans = $followService->getFollowerCount($target);
$userPosts = $postService->getUserPosts($target);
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
        <h5 class="fw-normal">👤 個人檔案</h5>
        <div class="card shadow-sm p-4 rounded-4 mb-4">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <img src="<?= htmlspecialchars(S3Images::url($avatar)) ?>" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover;" class="me-3">
                    <div>
                        <h4 class="fw-bold"><?= htmlspecialchars($target) ?></h4>
                        <p class="text-muted">@<?= htmlspecialchars($target) ?></p>
                        <p><?= htmlspecialchars($bio) ?></p>
                        <small class="text-muted"><?= htmlspecialchars($gender) ?>｜<?= $fans ?> 位粉絲</small>
                    </div>
                </div>
                <?php if (!$is_self && $viewer): ?>
                    <form method="post">
                        <input type="hidden" name="action" value="<?= $is_following ? 'unfollow' : 'follow' ?>">
                        <button class="btn btn-outline-dark"><?= $is_following ? '取消追蹤' : '追蹤' ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <h6>📝 <?= htmlspecialchars($target) ?> 的貼文</h6>
        <?php foreach ($userPosts as $post): ?>
            <div class="card mb-3 p-3">
                <p><?= nl2br(htmlspecialchars($post['message'] ?? '')) ?></p>
                <?php if (!empty($post['image'] ?? '')): ?>
                    <img src="<?= htmlspecialchars(S3Images::url($post['image'])) ?>" class="img-fluid rounded" style="max-width:300px">
                <?php endif; ?>
                <div class="mt-2 text-muted small">❤️ <?= (int) ($post['likes'] ?? 0) ?> 喜歡 ｜ <a href="thread.php?id=<?= (int) $post['id'] ?>" class="text-muted">💬 <?= (int) ($post['reply_count'] ?? 0) ?> 回覆</a></div>
                <div class="mt-2 ps-2 border-start">
                    <?php foreach ($post['replies'] ?? [] as $reply): ?>
                        <div class="small mb-1 ps-2">
                            <a href="profile.php?u=<?= urlencode($reply['user']) ?>" class="text-decoration-none fw-bold">@<?= htmlspecialchars($reply['user']) ?></a>
                            <?= htmlspecialchars($reply['message'] ?? '') ?>
                        </div>
                    <?php endforeach; ?>
                    <?php foreach ($post['comments'] ?? [] as $c): ?>
                        <div class="text-muted small ps-2">💬 <?= htmlspecialchars($c) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
</body>
</html>
