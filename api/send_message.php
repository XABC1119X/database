<?php
require_once __DIR__ . '/../core/start_session.php';
require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $user = requireLogin();
    $other = $_POST['u'] ?? '';
    $text = $_POST['msg'] ?? '';

    $userService = new UserService();
    if ($other === '' || $other === $user || !$userService->userExists($other)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => '聊天室對象不存在'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $chatService = new ChatService();
    if (!$chatService->canChat($user, $other)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => '你必須先追蹤對方，才能傳訊息'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $id = $chatService->sendMessage($user, $other, $text);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => '訊息不能空白'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    echo json_encode(['ok' => true, 'id' => $id], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
