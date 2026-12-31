<?php
declare(strict_types=1);

/**
 * Shared bootstrap for the Shree Digital backend.
 * Works with PHP 8.0+ on shared hosting (Hostinger / LiteSpeed).
 */

define('SD_ROOT', dirname(__DIR__));
define('SD_CONFIG_FILE', SD_ROOT . '/config/config.php');
define('SD_LOCK_FILE', SD_ROOT . '/config/installed.lock');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

/**
 * Load the configuration (config/config.php returns an array).
 * Missing keys fall back to safe defaults.
 */
function sd_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    if (!is_file(SD_CONFIG_FILE)) {
        throw new RuntimeException('Missing config/config.php. Copy config/config.example.php to config/config.php and fill in your settings.');
    }

    $loaded = require SD_CONFIG_FILE;
    if (!is_array($loaded)) {
        throw new RuntimeException('config/config.php must return an array.');
    }

    $defaults = [
        'site' => [
            'name' => 'Shree Digital',
            'timezone' => 'Asia/Kolkata',
        ],
        'db' => [
            'host' => 'localhost',
            'port' => 3306,
            'name' => '',
            'user' => '',
            'pass' => '',
            'charset' => 'utf8mb4',
        ],
        'smtp' => [
            'enabled' => false,
            'host' => '',
            'port' => 465,
            'secure' => 'ssl',
            'user' => '',
            'pass' => '',
            'from_email' => '',
            'from_name' => 'Shree Digital',
            'to_email' => '',
            'to_name' => 'Shree Digital',
            'cc_email' => '',
            'timeout' => 15,
        ],
        'security' => [
            'rate_limit_max' => 5,
            'rate_limit_window' => 15,
        ],
        'setup' => [
            'key' => '',
        ],
        'debug' => false,
    ];

    $config = array_replace_recursive($defaults, $loaded);

    $timezone = (string)($config['site']['timezone'] ?? 'Asia/Kolkata');
    if ($timezone !== '' && !@date_default_timezone_set($timezone)) {
        date_default_timezone_set('UTC');
    }

    return $config;
}

/**
 * Autoload the small Sd\ namespace from app/.
 */
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'Sd\\', 3) !== 0) {
        return;
    }
    $file = SD_ROOT . '/app/' . str_replace('\\', '/', substr($class, 3)) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

/**
 * Escape a value for HTML output.
 */
function sd_h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sd_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
}
