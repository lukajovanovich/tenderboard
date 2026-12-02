<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Holds a single shared PDO connection for the whole request (singleton).
 *
 * PHP starts from scratch on every HTTP request, so "singleton" here means
 * "one connection per request", not one connection for the app's lifetime
 * like a static field in a long-running Java/C# server would be.
 */
final class Database
{
    private static ?PDO $connection = null;

    /** @var array{host:string, port:int, name:string, user:string, pass:string}|null */
    private static ?array $config = null;

    // No instances: the class is only a holder for the shared connection.
    private function __construct()
    {
    }

    /** Must be called once at startup, before the first connection() call. */
    public static function configure(array $config): void
    {
        self::$config = $config;
        self::$connection = null;
    }

    public static function connection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        if (self::$config === null) {
            throw new \LogicException('Database::configure() must be called before connection().');
        }

        $c = self::$config;
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['name']);

        self::$connection = new PDO($dsn, $c['user'], $c['pass'], [
            // Throw exceptions on SQL errors instead of silently returning false.
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // fetch() returns ['column' => value] arrays, without numeric duplicates.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Use real server-side prepared statements, so query and data
            // travel separately to MySQL. This is the core of SQL injection protection.
            PDO::ATTR_EMULATE_PREPARES   => false,
            // UPDATE's rowCount() counts matched rows, even when the new values equal the old ones.
            // Otherwise saving a form without changes would look like "tender not found".
            PDO::MYSQL_ATTR_FOUND_ROWS   => true,
        ]);

        return self::$connection;
    }
}
