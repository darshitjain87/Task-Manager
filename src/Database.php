<?php

declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $db = getenv('DB_HOST') !== false
                ? [
                    'host'     => getenv('DB_HOST'),
                    'port'     => (int) (getenv('DB_PORT') ?: 3306),
                    'name'     => self::env('DB_NAME'),
                    'user'     => self::env('DB_USER'),
                    'password' => self::env('DB_PASSWORD'),
                    'charset'  => 'utf8mb4',
                ]
                : (require __DIR__ . '/../config/config.php')['db'];

            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $db['host'],
                $db['port'],
                $db['name'],
                $db['charset']
            );

            self::$pdo = new PDO($dsn, $db['user'], $db['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$pdo;
    }

    private static function env(string $name): string
    {
        $value = getenv($name);
        if ($value === false || $value === '') {
            throw new RuntimeException("Missing environment variable: $name");
        }

        return $value;
    }
}