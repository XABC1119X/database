<?php
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/partials/post_card.php';

$user = currentUser();
$postService = new PostService();
$userService = new UserService();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'post':
                $imagePath = UploadService::saveImageFile($_FILES['image_file'] ?? [], 'posts');
                $postService->createPost($user, $_POST['message'] ?? '', $imagePath);
                break;
            case 'like':
                $postService->likePost((int) ($_POST['post_id'] ?? 0), $user);
                break;
            case 'comment':
                $imagePath = UploadService::saveImageFile($_FILES['image_file'] ?? [], 'posts');
                $postService->replyToPost(
                    (int) ($_POST['post_id'] ?? 0),
                    $user,
                    $_POST['comment'] ?? '',
                    $imagePath
                );
                break;
        }
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }

    if ($error === '') {
        header('Location: index.php');
        exit();
    }
}

$users = $userService->getAllUsers();
$posts = $postService->getAllPosts();
$shareTargets = [];
if ($user) {
    $chatServiceForShare = new ChatService();
    $shareTargets = $chatServiceForShare->getAllowedChatUsers($user);
}
?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'partials/head.php'; ?>
</head>
<body>
<?php include 'partials/newpost_modal.php'; ?>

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

<div class="app-shell">
    <?php include 'partials/sidebar.php'; ?>

    <main class="content">
        <div class="feed-header">
            <div class="feed-title">
                <span style="font-size:24px">🧵</span>
                <div>
                    <h3>首頁</h3>
                    <small>看看大家正在聊什麼</small>
                </div>
            </div>
            <div class="header-actions">
                <a href="search.php" class="round-button" title="搜尋">🔍</a>
                <a href="new_post.php" class="thread-button dark pop-button" data-target="#newPostModal">＋ 發文</a>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger m-3"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <section class="composer-card">
            <?php
                $currentAvatar = $user && isset($users[$user]['avatar']) ? $users[$user]['avatar'] : 'img/avatar.png';
            ?>
            <img src="<?= htmlspecialchars(S3Images::url($currentAvatar)) ?>" class="avatar" alt="目前使用者">
            <div class="composer-main">
                <?php if ($user): ?>
                    <?php if (!empty($users[$user]['flagged'])): ?>
                        <a class="d-block mb-2 small" href="profile.php#reflection"><?= reportBadge($users[$user]) ?> 前往反省專區</a>
                    <?php endif; ?>
                    <button type="button" class="composer-trigger pop-button" data-target="#newPostModal">有什麼新鮮事？</button>
                    <div class="composer-tools">
                        <span>可以上傳圖片、發佈貼文、和朋友互動</span>
                        <a href="new_post.php" class="thread-button dark pop-button" data-target="#newPostModal">發佈</a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="composer-trigger text-decoration-none d-flex align-items-center">登入後開始發文</a>
                <?php endif; ?>
            </div>
        </section>

        <div id="feed">
            <?php if (empty($posts)): ?>
                <div class="feed-empty">
                    <h5>還沒有貼文</h5>
                    <p>按右上角「發文」建立第一則貼文。</p>
                </div>
            <?php endif; ?>
            <?php foreach (array_reverse($posts) as $post): ?>
                <?= renderPostCard($post, $users, $user) ?>
            <?php endforeach; ?>
        </div>
    </main>

    <aside class="right-rail">
        <div class="rail-card">
            <h6>快速操作</h6>
            <div class="quick-actions">
                <a href="new_post.php" class="thread-button dark pop-button" data-target="#newPostModal">＋ 新增貼文</a>
                <a href="message.php" class="thread-button">💬 開啟訊息</a>
                <a href="search.php" class="thread-button">🔍 搜尋使用者</a>
            </div>
        </div>
        <div class="rail-card">
            <h6>小提醒</h6>
            <p class="text-muted small mb-0">菜菜撈撈</p>
        </div>
    </aside>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".pop-button").forEach(function(button) {
        button.addEventListener("click", function (event) {
            const targetSelector = button.getAttribute("data-target");
            const popOut = targetSelector ? document.querySelector(targetSelector) : null;
            if (popOut) {
                event.preventDefault();
                popOut.style.display = "flex";
                if (window.gsap) {
                    gsap.fromTo(popOut, { opacity: 0 }, { opacity: 1, duration: 0.3 });
                }
            }
        });
    });

    document.querySelectorAll(".close-button").forEach(function(button) {
        button.addEventListener("click", function () {
            const popOut = button.closest(".pop-out");
            if (popOut) {
                if (window.gsap) {
                    gsap.to(popOut, {
                        opacity: 0,
                        duration: 0.5,
                        onComplete: function () {
                            popOut.style.display = "none";
                        }
                    });
                } else {
                    popOut.style.display = "none";
                }
            }
        });
    });

    const feed = document.getElementById('feed');
    const newPostForm = document.getElementById('newPostForm');

    function getLatestPostId() {
        let latest = 0;
        document.querySelectorAll('.post-card[data-post-id]').forEach(function(card) {
            latest = Math.max(latest, parseInt(card.dataset.postId || '0', 10));
        });
        return latest;
    }

    function prependPosts(htmlItems) {
        htmlItems.forEach(function(html) {
            const wrapper = document.createElement('div');
            wrapper.innerHTML = html.trim();
            const card = wrapper.firstElementChild;
            if (card && !document.querySelector('.post-card[data-post-id="' + card.dataset.postId + '"]')) {
                feed.prepend(card);
            }
        });
    }

    if (newPostForm) {
        newPostForm.addEventListener('submit', async function(event) {
            event.preventDefault();
            const button = newPostForm.querySelector('button[type="submit"]');
            if (button) {
                button.disabled = true;
                button.textContent = '發佈中...';
            }

            try {
                const response = await fetch('api/create_post.php', {
                    method: 'POST',
                    body: new FormData(newPostForm)
                });
                const rawText = await response.text();
                let result;
                try {
                    result = JSON.parse(rawText);
                } catch (parseError) {
                    alert('發佈失敗：後端沒有回傳正確 JSON。請先開啟 install.php，或檢查 XAMPP MySQL 是否啟動。\n\n伺服器回應：\n' + rawText.slice(0, 500));
                    return;
                }
                if (!result.ok) {
                    alert(result.error || '發佈失敗');
                    return;
                }
                prependPosts([result.html]);
                newPostForm.reset();
                const modal = document.getElementById('newPostModal');
                if (modal) modal.style.display = 'none';
            } catch (error) {
                alert('發佈失敗，請確認 XAMPP Apache / MySQL 是否正在執行。');
            } finally {
                if (button) {
                    button.disabled = false;
                    button.textContent = '發佈';
                }
            }
        });
    }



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
        const author = shareButton.dataset.postAuthor || '';
        const text = shareButton.dataset.postText || '這則貼文包含圖片';
        sharePreview.textContent = `即將分享 @${author} 的貼文：「${text || '這則貼文包含圖片'}」`;
        shareError.textContent = '';
        shareModal.style.display = 'flex';
        if (window.gsap) {
            gsap.fromTo(shareModal, { opacity: 0 }, { opacity: 1, duration: 0.2 });
        }
    });

    if (shareForm) {
        shareForm.addEventListener('submit', async function(event) {
            event.preventDefault();
            shareError.textContent = '';
            const submitButton = shareForm.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = '分享中...';
            }
            try {
                const response = await fetch('api/share_post.php', {
                    method: 'POST',
                    body: new FormData(shareForm),
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (!data.ok) {
                    shareError.textContent = data.error || '分享失敗';
                    return;
                }
                shareModal.style.display = 'none';
                if (confirm('已分享到訊息。要開啟聊天室嗎？')) {
                    location.href = data.chat_url;
                }
            } catch (error) {
                shareError.textContent = '分享失敗，請確認 Apache / MySQL 是否正在執行。';
            } finally {
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.textContent = '送出分享';
                }
            }
        });
    }

    async function pollNewPosts() {
        try {
            const response = await fetch('api/posts.php?after_id=' + getLatestPostId());
            const result = await response.json();
            if (result.ok && result.html.length > 0) {
                prependPosts(result.html.reverse());
            }
        } catch (error) {
        }
    }

    setInterval(pollNewPosts, 5000);
});
</script>
</body>
</html>
