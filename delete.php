<?php
require_once __DIR__ . '/core/start_session.php';
require_once __DIR__ . '/bootstrap.php';

$user = requireLogin();
if (!validForm()) {
    http_response_code(403);
    exit('請重新整理頁面後再試。');
}
$id = (int)($_POST['id'] ?? 0);
$legacy = ($_POST['kind'] ?? '') === 'comment';
if (!(new PostRepository())->deleteOwn($id, $user, $legacy)) {
    http_response_code(404);
    exit('找不到可刪除的內容。');
}
$thread = (int)($_POST['thread'] ?? 0);
$target = 'index.php';
if ($thread && ($legacy || $thread !== $id)) {
    $target = 'thread.php?id=' . $thread;
} elseif (isset($_POST['profile'])) {
    $target = 'profile.php?u=' . rawurlencode($_POST['profile']);
}
header('Location: ' . $target, true, 303);
exit;
