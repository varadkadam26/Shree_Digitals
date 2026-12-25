<?php
declare(strict_types=1);

namespace Sd;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $cfg = \sd_config()['db'];
            $name = trim((string)($cfg['name'] ?? ''));
            $user = trim((string)($cfg['user'] ?? ''));
            if ($name === '' || $user === '') {
                throw new \RuntimeException('Database is not configured. Set db.name and db.user in config/config.php.');
            }

            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                (string)($cfg['host'] ?? 'localhost'),
                (int)($cfg['port'] ?? 3306),
                $name,
                (string)($cfg['charset'] ?? 'utf8mb4')
            );

            self::$pdo = new PDO($dsn, $user, (string)($cfg['pass'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }

        return self::$pdo;
    }

    /**
     * Create the tables. Safe to run again (IF NOT EXISTS).
     * Keep these queries in sync with database.sql.
     */
    public static function migrate(): void
    {
        $pdo = self::pdo();

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS admin_users (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                username VARCHAR(60) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_admin_username (username)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS inquiries (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(190) NOT NULL,
                phone VARCHAR(30) NOT NULL DEFAULT '',
                service VARCHAR(60) NOT NULL DEFAULT '',
                message TEXT NOT NULL,
                status ENUM('new','read','replied') NOT NULL DEFAULT 'new',
                mail_sent TINYINT(1) NOT NULL DEFAULT 0,
                mail_error VARCHAR(255) NOT NULL DEFAULT '',
                ip_address VARCHAR(45) NOT NULL DEFAULT '',
                user_agent VARCHAR(255) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_created_at (created_at),
                KEY idx_status (status),
                KEY idx_ip_created (ip_address, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    /**
     * Number of admin accounts. Throws if the DB or table is missing.
     */
    public static function adminCount(): int
    {
        $stmt = self::pdo()->query('SELECT COUNT(*) FROM admin_users');
        return (int)$stmt->fetchColumn();
    }

    public static function isInstalled(): bool
    {
        try {
            return self::adminCount() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
