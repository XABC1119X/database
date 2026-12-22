<?php
require_once __DIR__ . '/../core/start_session.php';
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../partials/post_card.php';

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');

$user = currentUser();
if (!$user) {
    echo json_encode(['ok' => false, 'error' => '請先登入']);
    exit();
}

try {
    $postService = new PostService();
    $userService = new UserService();
    $imagePath = UploadService::saveImageFile($_FILES['image_file'] ?? [], 'posts');
    $postId = $postService->createPost($user, $_POST['message'] ?? '', $imagePath);

    if (!$postId) {
        echo json_encode(['ok' => false, 'error' => '請輸入文字或上傳一張圖片']);
        exit();
    }

    $thread = $postService->getThread($postId);
    $users = $userService->getAllUsers();

    echo json_encode([
        'ok' => true,
        'post_id' => $postId,
        'html' => renderPostCard($thread['post'], $users, $user),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
