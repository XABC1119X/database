<?php
require_once __DIR__ . '/../core/start_session.php';
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../partials/post_card.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $afterId = max(0, (int) ($_GET['after_id'] ?? 0));
    $postService = new PostService();
    $userService = new UserService();
    $users = $userService->getAllUsers();
    $currentUser = currentUser();

    $html = [];
    foreach ($postService->getPostsAfterId($afterId) as $post) {
        $html[] = renderPostCard($post, $users, $currentUser);
    }

    echo json_encode(['ok' => true, 'html' => $html], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
