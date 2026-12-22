<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/services/UploadService.php';

$apply = ($argv[1] ?? '') === '--upload';
$count = 0;
foreach (['avatars', 'posts'] as $folder) {
    foreach (glob(__DIR__ . "/uploads/$folder/*") as $file) {
        if (!is_file($file) || is_link($file)) {
            continue;
        }
        $key = "uploads/$folder/" . basename($file);
        $mime = getimagesize($file)['mime'] ?? '';
        if (!isset(UploadService::ALLOWED_MIME[$mime]) || filesize($file) > UploadService::MAX_BYTES) {
            throw new RuntimeException("圖片格式或大小不符 $key");
        }
        if ($apply) {
            S3Images::put($key, $file, $mime, true);
        }
        echo ($apply ? 'Verified ' : 'Preview ') . $key . PHP_EOL;
        $count++;
    }
}
echo "Total $count" . PHP_EOL;
