<?php
require_once __DIR__ . '/../core/start_session.php';
require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $user = requireLogin();
    $receiver = trim((string)($_POST['receiver'] ?? ''));
    $postId = (int)($_POST['post_id'] ?? 0);

    if ($receiver === '' || $postId <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => '請選擇好友和貼文'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $userService = new UserService();
    if ($receiver === $user || !$userService->userExists($receiver)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => '好友不存在'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $chatService = new ChatService();
    if (!$chatService->canChat($user, $receiver)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => '你必須先追蹤對方，才能分享貼文到訊息'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $postRepository = new PostRepository();
    $post = $postRepository->findByIdWithDetails($postId);
    if (!$post) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => '找不到這則貼文'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $author = $post['username'] ?? $post['user'] ?? '';
    $message = trim((string)($post['message'] ?? ''));
    $excerpt = mb_substr($message !== '' ? $message : '這則貼文包含圖片', 0, 80, 'UTF-8');
    if (mb_strlen($message, 'UTF-8') > 80) {
        $excerpt .= '...';
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $basePath = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/PhpTest/api/share_post.php')), '/\\');
    $url = $scheme . '://' . $host . $basePath . '/thread.php?id=' . $postId;

    $shareText = "分享一則貼文給你\n@{$author}：{$excerpt}\n{$url}";
    $id = $chatService->sendMessage($user, $receiver, $shareText);

    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => '分享失敗，請確認你有追蹤對方'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    echo json_encode([
        'ok' => true,
        'id' => $id,
        'chat_url' => 'chat.php?u=' . urlencode($receiver),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
