<?php
require_once __DIR__ . '/S3Images.php';

class UploadService
{
    public const MAX_BYTES = 5242880; // 5MB
    public const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public static function saveImageFile(array $file, string $folder = 'posts'): string
    {
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return '';
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('圖片上傳失敗，請重新選擇檔案。');
        }

        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new RuntimeException('圖片太大，請上傳 5MB 以下的圖片。');
        }

        $tmpName = $file['tmp_name'] ?? '';
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new RuntimeException('找不到上傳的圖片暫存檔。');
        }

        $info = @getimagesize($tmpName);
        $mime = $info['mime'] ?? '';
        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new RuntimeException('只支援 JPG、PNG、GIF、WEBP 圖片。');
        }

        if (!in_array($folder, ['avatars', 'posts', 'chat'], true)) {
            throw new RuntimeException('不支援此圖片分類。');
        }
        $key = 'uploads/' . $folder . '/' . date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . self::ALLOWED_MIME[$mime];
        try {
            S3Images::put($key, $tmpName, $mime);
        } catch (Throwable $error) {
            error_log('S3 upload failed: ' . get_class($error));
            throw new RuntimeException('圖片無法上傳至 S3，請確認儲存服務設定。', 0, $error);
        }
        return $key;
    }
}
