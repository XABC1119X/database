<?php

class DatabaseInitializer
{
    public static function install(): void
    {
        $config = require __DIR__ . '/../config/database.php';
        if ($config['auth'] === 'iam' || $config['auth'] === 'password') {
            throw new RuntimeException('遠端資料庫模式不允許透過網站安裝資料庫。');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;charset=%s',
            $config['host'],
            $config['port'],
            $config['charset']
        );
        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $schema = file_get_contents(__DIR__ . '/../sql/schema.sql');
        foreach (self::parseStatements($schema) as $sql) {
            $pdo->exec($sql);
        }

        $pdo->exec('USE `' . str_replace('`', '``', $config['dbname']) . '`');

        $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count === 0) {
            self::seedUsers($pdo);
        }
    }

    public static function migrate(PDO $pdo): void
    {

        self::ensureBaseTables($pdo);
        if (!self::columnExists($pdo, 'chat_messages', 'group_id')) {
            $pdo->exec('ALTER TABLE chat_messages
  MODIFY receiver VARCHAR(50) NULL,
  ADD group_id INT UNSIGNED NULL,
  ADD image VARCHAR(500) NULL,
  ADD request_id CHAR(32) NULL,
  ADD UNIQUE KEY uq_chat_request (sender, request_id),
  ADD KEY idx_group_messages (group_id, id),
  ADD FOREIGN KEY (group_id) REFERENCES chat_groups(id) ON DELETE CASCADE');
        }
        if (!self::tableExists($pdo, 'posts')) {
            return;
        }

        if (!self::columnExists($pdo, 'posts', 'parent_id')) {
            $pdo->exec(
                "ALTER TABLE posts ADD COLUMN parent_id INT UNSIGNED NULL DEFAULT NULL COMMENT '回覆哪一則貼文；NULL 表示主貼文' AFTER username"
            );
        }

        if (!self::indexExists($pdo, 'posts', 'idx_posts_parent_id')) {
            $pdo->exec('ALTER TABLE posts ADD INDEX idx_posts_parent_id (parent_id)');
        }

        if (!self::foreignKeyExists($pdo, 'posts', 'fk_posts_parent')) {
            try {
                $pdo->exec(
                    'ALTER TABLE posts ADD CONSTRAINT fk_posts_parent FOREIGN KEY (parent_id) REFERENCES posts (id) ON DELETE CASCADE ON UPDATE CASCADE'
                );
            } catch (PDOException $e) {
                
                if ((int) $e->getCode() !== 23000) {
                    throw $e;
                }
            }
        }
    }

    private static function ensureBaseTables(PDO $pdo): void
    {
        $schemaPath = __DIR__ . '/../sql/schema.sql';
        if (!is_file($schemaPath)) {
            return;
        }

        $schema = file_get_contents($schemaPath);
        foreach (self::parseStatements($schema) as $sql) {
            $normalized = strtoupper(ltrim($sql));
            if (strpos($normalized, 'CREATE TABLE IF NOT EXISTS') === 0) {
                $pdo->exec($sql);
            }
        }
    }

    private static function tableExists(PDO $pdo, string $table): bool
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $stmt->execute([$table]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private static function columnExists(PDO $pdo, string $table, string $column): bool
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private static function indexExists(PDO $pdo, string $table, string $index): bool
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $stmt->execute([$table, $index]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private static function foreignKeyExists(PDO $pdo, string $table, string $constraint): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
        );
        $stmt->execute([$table, $constraint]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private static function parseStatements(string $schema): array
    {
        $lines = explode("\n", $schema);
        $buffer = '';
        $statements = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || strpos($trimmed, '--') === 0) {
                continue;
            }
            $buffer .= $line . "\n";
            if (substr(rtrim($line), -1) === ';') {
                $sql = trim($buffer);
                if ($sql !== '') {
                    $statements[] = $sql;
                }
                $buffer = '';
            }
        }

        return $statements;
    }

    private static function seedUsers(PDO $pdo): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO users (username, password, avatar, bio, gender) VALUES (?, ?, ?, ?, ?)'
        );
        $seeds = [
            ['000', '000', 'img/godtone.jpg'],
            ['111', '111', 'https://ibb.co/TDSVhc2K'],
        ];
        foreach ($seeds as [$username, $password, $avatar]) {
            $stmt->execute([
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $avatar,
                '這人很懶沒留下任何訊息',
                '男性',
            ]);
        }
    }
}
