<?php

class UploadService
{
    private const MAX_BYTES = 5242880; // 5MB
    private const ALLOWED_MIME = [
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

        $safeFolder = preg_replace('/[^a-zA-Z0-9_-]/', '', $folder) ?: 'posts';
        $uploadDir = __DIR__ . '/../uploads/' . $safeFolder;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $extension = self::ALLOWED_MIME[$mime];
        $filename = date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $target = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($tmpName, $target)) {
            throw new RuntimeException('無法儲存圖片，請確認 uploads 資料夾可寫入。');
        }

        return 'uploads/' . $safeFolder . '/' . $filename;
    }
}
