<?php
require_once __DIR__ . '/../core/start_session.php';
require_once __DIR__ . '/../bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

header('Cache-Control: no-store');
try {
    $user = requireLogin();
    $service = new ChatService();
    if (!validForm()) throw new DomainException('請重新整理聊天室後再試，並確認圖片未超過上傳限制。');
    $id = $service->submit($user, $_POST, $_FILES['image_file'] ?? []);
    echo json_encode(['ok' => true, 'id' => $id]);
 } catch (DomainException $e) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('Chat failed: ' . get_class($e));
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => '聊天室暫時無法使用，請稍後再試。']);
}
