<?php

use Aws\S3\S3Client;
use Aws\S3\Exception\S3Exception;

final class S3Images
{
    private static function client(): S3Client
    {
        static $client;
        if ($client) {
            return $client;
        }
        $loader = dirname(__DIR__) . '/vendor/autoload.php';
        if (is_file($loader)) {
            require_once $loader;
        }
        $region = getenv('AWS_REGION') ?: getenv('AWS_DEFAULT_REGION');
        if (!$region || !getenv('S3_BUCKET') || !class_exists(S3Client::class)) {
            throw new RuntimeException('請確認 AWS SDK、AWS_REGION 和 S3_BUCKET 設定。');
        }
        return $client = new S3Client(['version' => 'latest', 'region' => $region]);
    }

    private static function object(string $key): array
    {
        if (!preg_match('~\Auploads/(avatars|posts|chat)/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|gif|webp)\z~i', $key)) {
            throw new InvalidArgumentException('圖片路徑無效');
        }
        return ['Bucket' => getenv('S3_BUCKET'), 'Key' => $key];
    }

    public static function put(string $key, string $path, string $mime, bool $verify = false): void
    {
        $client = self::client();
        $object = self::object($key);
        $hash = hash_file('sha256', $path, true);
        try {
            $client->putObject($object + [
                'SourceFile' => $path,
                'ContentType' => $mime,
                'IfNoneMatch' => '*',
                'ChecksumSHA256' => base64_encode($hash),
            ]);
        } catch (S3Exception $error) {
            if (!$verify || $error->getStatusCode() !== 412) {
                throw $error;
            }
        }
        if ($verify) {
            $result = $client->getObject($object);
            if (hash('sha256', (string) $result['Body'], true) !== $hash) {
                throw new RuntimeException("S3 圖片內容不符，已停止搬移 $key");
            }
        }
    }

    public static function url(?string $key): string
    {
        static $urls = [];
        $fallback = 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><rect width="80" height="80" fill="#eee"/><g fill="#999"><circle cx="40" cy="28" r="15"/><ellipse cx="40" cy="76" rx="32" ry="29"/></g></svg>');
        if (!$key || str_starts_with($key, 'img/')) {
            return $fallback;
        }
        if (isset($urls[$key])) {
            return $urls[$key];
        }
        try {
            $object = self::object($key);
            $client = self::client();
            $command = $client->getCommand('GetObject', $object);
            return $urls[$key] = (string) $client->createPresignedRequest($command, '+30 minutes')->getUri();
        } catch (Throwable $error) {
            error_log('S3 image URL failed: ' . get_class($error));
            return $urls[$key] = $fallback;
        }
    }
}
