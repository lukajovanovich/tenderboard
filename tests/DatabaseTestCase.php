<?php

declare(strict_types=1);

namespace Tests;

use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

/**
 * Base class for tests that need a real MySQL database.
 *
 * - Uses a separate database "<DB_NAME>_test", so tests never touch real data.
 * - Recreates it from database/schema.sql once per test run.
 * - Wraps every test in a transaction and rolls it back afterwards,
 *   so each test starts from the same clean state.
 * - If MySQL is not running, the tests are skipped instead of failing.
 */
abstract class DatabaseTestCase extends TestCase
{
    private static ?PDO $pdo = null;
    private static ?string $unavailableReason = null;

    protected PDO $db;

    protected function setUp(): void
    {
        $this->db = self::connection();
        $this->db->beginTransaction();
    }

    protected function tearDown(): void
    {
        // $db is not set when the test was skipped because MySQL is down.
        if (isset($this->db) && $this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }

    private static function connection(): PDO
    {
        if (self::$unavailableReason !== null) {
            self::markTestSkipped(self::$unavailableReason);
        }

        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $config = (require dirname(__DIR__) . '/config/config.php')['db'];
        $testDb = $config['name'] . '_test';

        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $config['host'], $config['port']),
                $config['user'],
                $config['pass'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::MYSQL_ATTR_FOUND_ROWS   => true,
                ],
            );
        } catch (PDOException $e) {
            self::$unavailableReason = 'MySQL is not available: ' . $e->getMessage();
            self::markTestSkipped(self::$unavailableReason);
        }

        $pdo->exec("DROP DATABASE IF EXISTS `{$testDb}`");
        $pdo->exec("CREATE DATABASE `{$testDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$testDb}`");

        // Reuse the real schema, minus its own CREATE DATABASE / USE lines.
        $schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
        $schema = preg_replace('/^\s*(CREATE DATABASE|USE)\b.*$/mi', '', $schema);
        $pdo->exec($schema);

        return self::$pdo = $pdo;
    }
}
