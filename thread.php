<?php
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$user = currentUser();
$postService = new PostService();
$userService = new UserService();
$users = $userService->getAllUsers();
$shareTargets = [];
if ($user) {
    $chatServiceForShare = new ChatService();
    $shareTargets = $chatServiceForShare->getAllowedChatUsers($user);
}
$postId = (int) ($_GET['id'] ?? 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $action = $_POST['action'] ?? '';
    $targetId = (int) ($_POST['post_id'] ?? $postId);

    try {
        if ($action === 'like') {
            $postService->likePost($targetId, $user);
        } elseif ($action === 'reply') {
            $imagePath = UploadService::saveImageFile($_FILES['image_file'] ?? [], 'posts');
            $postService->replyToPost($targetId, $user, $_POST['message'] ?? '', $imagePath);
        }
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }

    if ($error === '') {
        header('Location: thread.php?id=' . $postId);
        exit();
    }
}

$thread = $postService->getThread($postId);
if (!$thread) {
    echo "<script>alert('找不到這則貼文'); location.href='index.php';</script>";
    exit();
}

$post = $thread['post'];
$replies = $thread['replies'];
$postUser = $post['user'];
$avatar = $users[$postUser]['avatar'] ?? 'img/avatar.png';
?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'partials/head.php'; ?>
</head>
<body class="bg-light">
<div class="app-shell app-shell-simple">
    <?php include 'partials/sidebar.php'; ?>

    <main class="content thread-content">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="d-flex align-items-center mb-3">
            <a href="index.php" class="btn btn-sm btn-outline-secondary me-2">← 返回</a>
            <h5 class="fw-normal mb-0">🧵 對話串</h5>
        </div>

        <div class="card mb-3 p-3 border-dark">
            <div class="d-flex align-items-center mb-2">
                <a href="profile.php?u=<?= urlencode($postUser) ?>">
                    <img src="<?= htmlspecialchars(S3Images::url($avatar)) ?>" class="me-2" style="width:44px; height:44px; border-radius:50%; object-fit:cover;">
                </a>
                <div>
                    <a href="profile.php?u=<?= urlencode($postUser) ?>" class="text-decoration-none fw-bold">@<?= htmlspecialchars($postUser) ?></a> <?= reportBadge($users[$postUser] ?? null) ?><br>
                    <small class="text-muted"><?= htmlspecialchars($post['time'] ?? '') ?></small>
                </div>
            </div>

            <p><?= nl2br(htmlspecialchars($post['message'] ?? '')) ?></p>
            <?php if (!empty($post['image'] ?? '')): ?>
                <img src="<?= htmlspecialchars(S3Images::url($post['image'])) ?>" class="img-fluid rounded" style="max-width:360px">
            <?php endif; ?>

            <?= deleteButton($post, $user, $postId) ?>
            <div class="mt-2">
                <?php if ($user): ?>
                    <form method="post" class="d-inline">
                        <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                        <input type="hidden" name="action" value="like">
                        <button type="submit" class="btn btn-outline-danger btn-sm">❤️ <?= (int) ($post['likes'] ?? 0) ?> 喜歡</button>
                    </form>
                <?php else: ?>
                    <span class="text-muted small">❤️ <?= (int) ($post['likes'] ?? 0) ?> 喜歡</span>
                <?php endif; ?>
                <span class="text-muted small ms-2">💬 <?= (int) ($post['reply_count'] ?? 0) ?> 回覆</span>
                    <button type="button" class="btn btn-outline-secondary btn-sm ms-2 share-post-button" data-post-id="<?= (int) $post['id'] ?>" data-post-author="<?= htmlspecialchars($postUser) ?>" data-post-text="<?= htmlspecialchars(mb_substr((string)($post['message'] ?? ''), 0, 60, 'UTF-8')) ?>">↗ 分享</button>
            </div>

            <?php if ($user): ?>
                <form method="post" enctype="multipart/form-data" class="mt-3">
                    <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                    <input type="hidden" name="action" value="reply">
                    <textarea name="message" class="form-control form-control-sm mb-2" placeholder="回覆 @<?= htmlspecialchars($postUser) ?>..." required></textarea>
                    <input type="file" name="image_file" accept="image/*" class="form-control form-control-sm mb-2">
                    <button type="submit" class="btn btn-sm btn-dark">送出回覆</button>
                </form>
            <?php endif; ?>
        </div>

        <?php foreach ($post['comments'] as $c): ?>
            <div class="card mb-2 p-3"><?= htmlspecialchars('@' . $c['username'] . ': ' . $c['content']) ?>
                <?= deleteButton($c, $user, $postId) ?>
            </div>
        <?php endforeach; ?>
        <h6 class="text-muted mb-3">回覆</h6>
        <?php if (empty($replies)): ?>
            <p class="text-muted">目前還沒有回覆。</p>
        <?php endif; ?>

        <?php foreach ($replies as $reply): ?>
            <?php
                $replyUser = $reply['user'];
                $replyAvatar = $users[$replyUser]['avatar'] ?? 'img/avatar.png';
            ?>
            <div class="card mb-2 p-3 ms-3 border-start border-3">
                <div class="d-flex align-items-center mb-2">
                    <a href="profile.php?u=<?= urlencode($replyUser) ?>">
                        <img src="<?= htmlspecialchars(S3Images::url($replyAvatar)) ?>" class="me-2" style="width:36px; height:36px; border-radius:50%; object-fit:cover;">
                    </a>
                    <div>
                        <a href="profile.php?u=<?= urlencode($replyUser) ?>" class="text-decoration-none fw-bold">@<?= htmlspecialchars($replyUser) ?></a> <?= reportBadge($users[$replyUser] ?? null) ?><br>
                        <small class="text-muted"><?= htmlspecialchars($reply['time'] ?? '') ?></small>
                    </div>
                </div>
                <p><?= nl2br(htmlspecialchars($reply['message'] ?? '')) ?></p>
                <?php if (!empty($reply['image'] ?? '')): ?>
                    <img src="<?= htmlspecialchars(S3Images::url($reply['image'])) ?>" class="img-fluid rounded" style="max-width:300px">
                <?php endif; ?>
                <?= deleteButton($reply, $user, $postId) ?>
                <a href="thread.php?id=<?= (int)$reply['id'] ?>" class="small">查看對話</a>
                <div class="mt-1">
                    <?php if ($user): ?>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="post_id" value="<?= (int) $reply['id'] ?>">
                            <input type="hidden" name="action" value="like">
                            <button type="submit" class="btn btn-outline-danger btn-sm">❤️ <?= (int) ($reply['likes'] ?? 0) ?></button>
                        </form>
                    <?php else: ?>
                        <span class="text-muted small">❤️ <?= (int) ($reply['likes'] ?? 0) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
</main>
    <aside class="right-rail">
        <div class="rail-card">
            <h6>對話串操作</h6>
            <div class="quick-actions">
                <a href="index.php" class="thread-button">← 回首頁</a>
                <a href="message.php" class="thread-button">💬 訊息</a>
            </div>
        </div>
    </aside>
</div>

<?php if ($user): ?>
<div id="sharePostModal" class="pop-out" aria-hidden="true">
    <div class="pop-out-panel share-panel">
        <div class="modal-topline">
            <h5 class="mb-0">分享貼文到訊息</h5>
            <button type="button" class="round-button close-button" aria-label="關閉">×</button>
        </div>
        <p id="sharePostPreview" class="share-preview text-muted small">選擇一位已追蹤的好友，這則貼文會像轉發一樣送到私訊。</p>
        <form id="sharePostForm">
            <input type="hidden" name="post_id" id="sharePostId">
            <label class="form-label small fw-bold">傳給</label>
            <select name="receiver" class="form-control mb-3" required>
                <option value="">選擇好友...</option>
                <?php foreach ($shareTargets as $target): ?>
                    <?php if ($target === $user || !isset($users[$target])) { continue; } ?>
                    <option value="<?= htmlspecialchars($target) ?>">@<?= htmlspecialchars($target) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (empty($shareTargets)): ?>
                <div class="alert alert-secondary small">你還沒有追蹤任何人，所以暫時不能分享到訊息。先到搜尋頁追蹤朋友。</div>
            <?php endif; ?>
            <div id="sharePostError" class="text-danger small mb-2"></div>
            <div class="d-flex gap-2 justify-content-end">
                <button type="button" class="thread-button close-button">取消</button>
                <button type="submit" class="thread-button dark" <?= empty($shareTargets) ? 'disabled' : '' ?>>送出分享</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.close-button').forEach(function(button) {
        button.addEventListener('click', function () {
            const popOut = button.closest('.pop-out');
            if (popOut) popOut.style.display = 'none';
        });
    });
    const shareModal = document.getElementById('sharePostModal');
    const shareForm = document.getElementById('sharePostForm');
    const sharePostId = document.getElementById('sharePostId');
    const sharePreview = document.getElementById('sharePostPreview');
    const shareError = document.getElementById('sharePostError');
    document.addEventListener('click', function(event) {
        const shareButton = event.target.closest('.share-post-button');
        if (!shareButton || !shareModal) return;
        event.preventDefault();
        sharePostId.value = shareButton.dataset.postId || '';
        sharePreview.textContent = `即將分享 @${shareButton.dataset.postAuthor || ''} 的貼文：「${shareButton.dataset.postText || '這則貼文包含圖片'}」`;
        shareError.textContent = '';
        shareModal.style.display = 'flex';
    });
    if (shareForm) {
        shareForm.addEventListener('submit', async function(event) {
            event.preventDefault();
            shareError.textContent = '';
            const submitButton = shareForm.querySelector('button[type="submit"]');
            if (submitButton) { submitButton.disabled = true; submitButton.textContent = '分享中...'; }
            try {
                const response = await fetch('api/share_post.php', { method: 'POST', body: new FormData(shareForm), headers: { 'Accept': 'application/json' }});
                const data = await response.json();
                if (!data.ok) { shareError.textContent = data.error || '分享失敗'; return; }
                shareModal.style.display = 'none';
                if (confirm('已分享到訊息。要開啟聊天室嗎？')) location.href = data.chat_url;
            } catch (error) {
                shareError.textContent = '分享失敗，請確認 Apache / MySQL 是否正在執行。';
            } finally {
                if (submitButton) { submitButton.disabled = false; submitButton.textContent = '送出分享'; }
            }
        });
    }
});
</script>
</body>
</html>
