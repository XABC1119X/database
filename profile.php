<?php
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$userService = new UserService();
$followService = new FollowService();
$postService = new PostService();

$viewer = currentUser();
$target = $_GET['u'] ?? $viewer;

$info = is_string($target) ? $userService->getUser($target) : null;
if (!$info) {
    echo "<script>alert('使用者不存在'); location.href='index.php';</script>";
    exit();
}

$target = $info['username'];
$notice = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['report', 'reflect'], true)) {
    $viewer = requireLogin();
    try {
        if (!validForm()) throw new DomainException('請重新整理後再試。');
        $reports = new ReportRepository();
        $round = (int)($_POST['report_round'] ?? 0);
        if ($_POST['action'] === 'report') {
            $reports->report($viewer, $target, $round, $_POST['request_id'] ?? '');
            $result = 'reported';
        } else {
            if ($target !== $viewer) throw new DomainException('只能在自己的個人檔案反省。');
            $reports->reflect($viewer, $round, $_POST['phrase'] ?? '');
            $result = 'cleared';
        }
        header('Location: profile.php?u=' . rawurlencode($target) . '&result=' . $result, true, 303);
        exit;
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Report failed: ' . get_class($e));
        $error = '操作失敗，請稍後再試。';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $viewer && $target !== $viewer) {
    $action = $_POST['action'] ?? '';
    if ($action === 'follow') {
        $followService->follow($viewer, $target);
    } elseif ($action === 'unfollow') {
        $followService->unfollow($viewer, $target);
    }
    header('Location: profile.php?u=' . urlencode($target));
    exit();
}

$avatar = $info['avatar'] ?? 'img/avatar.png';
$bio = $info['bio'] ?? '這人很懶沒留下任何訊息';
$gender = $info['gender'] ?? '未指定';

$is_self = $target === $viewer;
if (!$error && $viewer) {
    if (!$is_self && ($_GET['result'] ?? '') === 'reported') $notice = '已送出檢舉。';
    if ($is_self && empty($info['flagged']) && ($_GET['result'] ?? '') === 'cleared') {
        $notice = '已移除標籤，檢舉次數已歸零。';
    }
}
$is_following = $viewer && $followService->isFollowing($viewer, $target);
$fans = $followService->getFollowerCount($target);
$userPosts = $postService->getUserPosts($target);
?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'partials/head.php'; ?>
</head>
<body>
<div class="app-shell app-page">
    <?php include 'partials/sidebar.php'; ?>

    <div class="content page-content page-profile">
        <header class="feed-header"><div class="feed-title"><span aria-hidden="true">👤</span><h5><?= $pageTitles[$page] ?></h5></div>
                <?php if ($is_self && $viewer): ?>
                    <div class="header-actions">
                        <a class="thread-button" href="profile_edit.php">編輯</a>
                        <a class="thread-button mobile-logout" href="logout.php">登出</a>
                    </div>
                <?php endif; ?></header>
        <div class="profile-summary">
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($notice): ?><div class="alert alert-success" role="status"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="profile-person">
                    <img src="<?= htmlspecialchars(S3Images::url($avatar)) ?>" class="profile-avatar" alt="">
                    <div>
                        <h4 class="fw-bold"><?= htmlspecialchars($target) ?> <?= reportBadge($info) ?></h4>

                        <p class="profile-bio"><?= htmlspecialchars($bio) ?></p>
                        <small class="text-muted"><?= htmlspecialchars($gender) ?>｜<?= $fans ?> 位粉絲</small>
                    </div>
                </div>
                <?php if (!$is_self && $viewer): ?>
                    <div class="d-flex gap-2 flex-wrap">
                    <form method="post">
                        <input type="hidden" name="action" value="<?= $is_following ? 'unfollow' : 'follow' ?>">
                        <button class="btn btn-outline-dark"><?= $is_following ? '取消追蹤' : '追蹤' ?></button>
                    </form>
                    <?php if (empty($info['flagged'])): ?>
                        <form method="post" onsubmit="return confirm('確定要檢舉這位用戶嗎？每次送出都會計入一次。')">
                            <input type="hidden" name="action" value="report">
                            <input type="hidden" name="csrf" value="<?= formToken() ?>">
                            <input type="hidden" name="report_round" value="<?= (int)$info['report_round'] ?>">
                            <input type="hidden" name="request_id" value="<?= bin2hex(random_bytes(16)) ?>">
                            <button class="btn btn-outline-danger">檢舉</button>
                        </form>
                    <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($is_self && !empty($info['flagged'])): ?>
            <section class="card p-4 rounded-4 mb-4 border-warning" id="reflection">
                <h5>反省專區</h5>
                <p>請輸入「我錯了」並送出，即可移除標籤。檢舉次數會歸零，之後每累積 5 次檢舉會再次標註。</p>
                <form method="post">
                    <input type="hidden" name="action" value="reflect">
                    <input type="hidden" name="csrf" value="<?= formToken() ?>">
                    <input type="hidden" name="report_round" value="<?= (int)$info['report_round'] ?>">
                    <label class="form-label" for="phrase">反省內容</label>
                    <div class="input-group">
                        <input class="form-control" id="phrase" name="phrase" placeholder="我錯了" required autocomplete="off">
                        <button class="btn btn-dark">送出反省</button>
                    </div>
                </form>
            </section>
        <?php endif; ?>
        <h6 class="section-label">貼文 <span><?= count($userPosts) ?></span></h6>
        <?php if (!$userPosts): ?><p class="feed-empty">目前沒有貼文。</p><?php endif; ?>
        <?php foreach ($userPosts as $post): ?>
            <div class="profile-post">
                <div class="post-meta">
                    <a class="post-user" href="thread.php?id=<?= (int)$post['id'] ?>"><?= !empty($post['parent_id']) ? '回覆' : '貼文' ?></a>
                    <span class="post-time"><?= htmlspecialchars($post['time'] ?? '') ?></span>
                    <?= deleteButton($post, $viewer, 0, $target) ?>
                </div>
                    <p><?= nl2br(htmlspecialchars($post['message'] ?? '')) ?></p>
                <?php if (!empty($post['image'] ?? '')): ?>
                    <img src="<?= htmlspecialchars(S3Images::url($post['image'])) ?>" class="post-image mt-0">
                <?php endif; ?>
                <div class="mt-2 text-muted small">❤️ <?= (int) ($post['likes'] ?? 0) ?> 喜歡 ｜ <a href="thread.php?id=<?= (int) $post['id'] ?>" class="text-muted">💬 <?= (int) ($post['reply_count'] ?? 0) ?> 回覆</a></div>
                <div class="mt-2 ps-2 border-start">
                    <?php foreach ($post['replies'] ?? [] as $reply): ?>
                        <div class="small mb-1 ps-2">
                            <a href="profile.php?u=<?= urlencode($reply['user']) ?>" class="text-decoration-none fw-bold">@<?= htmlspecialchars($reply['user']) ?></a>
                            <?= htmlspecialchars($reply['message'] ?? '') ?>
                            <?= deleteButton($reply, $viewer, 0, $target) ?>
                        </div>
                    <?php endforeach; ?>
                    <?php foreach ($post['comments'] ?? [] as $c): ?>
                        <div class="text-muted small ps-2">💬 <?= htmlspecialchars('@' . $c['username'] . ': ' . $c['content']) ?> <?= deleteButton($c, $viewer, 0, $target) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
</body>
</html>
