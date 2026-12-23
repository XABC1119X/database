<?php
require_once __DIR__ . '/../core/start_session.php';
require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

header('Cache-Control: no-store');
try {
    $user = requireLogin();
    $service = new ChatService();
    $room = $service->room($user, $_GET);
    $after = max(0, (int)($_GET['after_id'] ?? 0));
    $messages = [];
    $recalled = [];
    foreach ($service->messages($user, $room, $after, true) as $row) {
        if ((int)$row['id'] <= $after) {
            $recalled[] = (int)$row['id'];
        } else {
            $messages[] = $row;
        }
    }
    echo json_encode(['ok' => true, 'messages' => $messages, 'recalled' => $recalled, 'can_chat' => $room['can']]);
 } catch (DomainException $e) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('Chat failed: ' . get_class($e));
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => '聊天室暫時無法使用，請稍後再試。']);
}
