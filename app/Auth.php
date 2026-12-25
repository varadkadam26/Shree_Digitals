<?php
declare(strict_types=1);

namespace Sd;

final class Auth
{
    public const MAX_ATTEMPTS = 5;
    public const LOCKOUT_SECONDS = 900;

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('sdadmin');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'secure' => \sd_is_https(),
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function check(): bool
    {
        self::start();
        return !empty($_SESSION['admin_id']);
    }

    /**
     * @return array{0:bool,1:string} [ok, error message]
     */
    public static function login(string $username, string $password): array
    {
        self::start();

        $now = time();
        $attempts = array_values(array_filter(
            (array)($_SESSION['login_attempts'] ?? []),
            static fn($t): bool => $now - (int)$t < self::LOCKOUT_SECONDS
        ));
        if (count($attempts) >= self::MAX_ATTEMPTS) {
            $_SESSION['login_attempts'] = $attempts;
            return [false, 'Too many failed attempts. Please try again in 15 minutes.'];
        }

        $stmt = Database::pdo()->prepare('SELECT id, username, password_hash FROM admin_users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, (string)$row['password_hash'])) {
            $attempts[] = $now;
            $_SESSION['login_attempts'] = $attempts;
            usleep(300000);
            return [false, 'Invalid username or password.'];
        }

        if (password_needs_rehash((string)$row['password_hash'], PASSWORD_DEFAULT)) {
            $rehash = Database::pdo()->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?');
            $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int)$row['id']]);
        }

        unset($_SESSION['login_attempts'], $_SESSION['csrf']);
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$row['id'];
        $_SESSION['admin_username'] = (string)$row['username'];

        return [true, ''];
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => (bool)$params['secure'],
                'httponly' => (bool)$params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();
    }

    public static function csrfToken(): string
    {
        self::start();
        if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function csrfValid($token): bool
    {
        self::start();
        return is_string($token)
            && !empty($_SESSION['csrf'])
            && is_string($_SESSION['csrf'])
            && hash_equals($_SESSION['csrf'], $token);
    }

    public static function requireAdmin(): void
    {
        self::start();
        if (!self::check()) {
            header('Location: login.php');
            exit;
        }
    }
}
