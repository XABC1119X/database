<?php
require_once __DIR__ . '/../core/start_session.php';
require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $user = requireLogin();
    $other = $_GET['u'] ?? '';
    $afterId = max(0, (int)($_GET['after_id'] ?? 0));

    $userService = new UserService();
    if ($other === '' || $other === $user || !$userService->userExists($other)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => '聊天室對象不存在']);
        exit();
    }

    $chatService = new ChatService();
    $messages = $chatService->getConversationAfterId($user, $other, $afterId);

    echo json_encode([
        'ok' => true,
        'messages' => $messages,
        'last_id' => empty($messages) ? $afterId : (int)end($messages)['id'],
        'can_chat' => $chatService->canChat($user, $other),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
