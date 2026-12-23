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
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!validForm()) throw new InvalidArgumentException('請重新整理後再試。');
        $id = $chatService->createGroup($user, $_POST['name'] ?? '', $_POST['members'] ?? []);
        header('Location: chat.php?g=' . $id, true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        $error = '無法建立群組，請稍後再試。';
    }
}
$groups = $chatService->groups($user);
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

    <section style="max-width:500px">
        <details class="bg-white border rounded p-3 mb-3" <?= $error ? 'open' : '' ?>>
            <summary class="fw-bold">＋ 建立群組</summary>
            <?php if ($error): ?><p role="alert" class="text-danger"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <?php if (count($allowed_users) < 2): ?>
                <p class="mt-2 mb-0">先<a href="search.php">追蹤</a>兩位朋友，就能開始群聊。</p>
            <?php else: ?>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= formToken() ?>">
                    <input class="form-control my-3" name="name" maxlength="60" required aria-label="群組名稱" placeholder="群組名稱">
                    <fieldset style="max-height:220px;overflow:auto">
                        <legend class="fs-6">邀請已追蹤的朋友（至少兩位）</legend>
                        <?php foreach ($allowed_users as $friend): ?>
                            <label class="d-block py-1"><input type="checkbox" name="members[]" value="<?= htmlspecialchars($friend) ?>"> @<?= htmlspecialchars($friend) ?></label>
                        <?php endforeach; ?>
                    </fieldset>
                    <button class="btn btn-dark mt-3">建立並進入群組</button>
                </form>
            <?php endif; ?>
        </details>
        <?php if ($groups): ?><h6>我的群組</h6><?php endif; ?>
        <?php foreach ($groups as $group): ?>
            <a class="d-flex justify-content-between bg-white rounded border p-3 mb-2 text-dark text-decoration-none" href="chat.php?g=<?= (int)$group['id'] ?>">
                <strong class="text-break"><?= htmlspecialchars($group['name']) ?></strong><span>→</span>
            </a>
        <?php endforeach; ?>
    </section>
    <h6 class="mt-3">一對一私訊</h6>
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
                            <strong>@<?= htmlspecialchars($name) ?></strong> <?= reportBadge($users[$name] ?? null) ?>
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
                        <strong>@<?= htmlspecialchars($name) ?></strong> <?= reportBadge($users[$name] ?? null) ?>
                    </div>
                    <span class="btn btn-sm btn-dark">傳訊息</span>
                </div>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</div></div></body></html>
