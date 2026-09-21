<?php

require_once __DIR__ . '/DatabaseInitializer.php';

class Database
{
    private static ?PDO $pdo = null;

    public static function connect(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $config = require __DIR__ . '/../config/database.php';
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            self::$pdo = self::createConnection($config, $options);
            DatabaseInitializer::migrate(self::$pdo);
        } catch (PDOException $e) {
            if ((int) $e->getCode() !== 1049) {
                throw $e;
            }
            DatabaseInitializer::install();
            self::$pdo = self::createConnection($config, $options);
            DatabaseInitializer::migrate(self::$pdo);
        }

        return self::$pdo;
    }

    private static function createConnection(array $config, array $options): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['dbname'],
            $config['charset']
        );

        return new PDO($dsn, $config['username'], $config['password'], $options);
    }
}
