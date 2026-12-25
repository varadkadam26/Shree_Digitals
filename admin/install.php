<?php
declare(strict_types=1);

/**
 * One-time installer: creates the database tables and the admin account.
 * Disable it after setup by deleting this file (a lock file also blocks reuse).
 */

use Sd\Auth;
use Sd\Database;

require_once __DIR__ . '/_layout.php';
admin_require_config();
Auth::start();

$lockExists = is_file(SD_LOCK_FILE);
$hasAdmin = false;
$dbError = '';
$error = '';
$done = false;
$lockWritten = true;

if (!$lockExists) {
    try {
        Database::pdo()->query('SELECT 1');
        $hasAdmin = Database::isInstalled();
    } catch (\Throwable $e) {
        $dbError = 'Could not connect to the database. Check the db settings in config/config.php.';
        error_log('[SD install] ' . $e->getMessage());
    }

    if ($hasAdmin) {
        $lockWritten = @file_put_contents(SD_LOCK_FILE, "installed " . date('c') . "\n") !== false;
        $lockExists = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$lockExists && $dbError === '') {
    $setupKey = (string)(sd_config()['setup']['key'] ?? '');
    $givenKey = (string)($_POST['setup_key'] ?? '');
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if (!Auth::csrfValid($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Reload the page and try again.';
    } elseif ($setupKey === '' || $setupKey === 'change-this-setup-key' || strlen($setupKey) < 8) {
        $error = 'Set a private setup.key (at least 8 characters) in config/config.php first.';
    } elseif (!hash_equals($setupKey, $givenKey)) {
        $error = 'The setup key is not correct.';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username)) {
        $error = 'Username must be 3 to 60 characters. Use letters, numbers, dot, dash or underscore.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } else {
        try {
            Database::migrate();
            if (Database::adminCount() > 0) {
                $lockWritten = @file_put_contents(SD_LOCK_FILE, "installed " . date('c') . "\n") !== false;
                $lockExists = true;
                $error = 'An admin account already exists. Delete admin/install.php and sign in.';
            } else {
                $stmt = Database::pdo()->prepare('INSERT INTO admin_users (username, password_hash, created_at) VALUES (?, ?, ?)');
                $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
                $done = true;
                $lockWritten = @file_put_contents(SD_LOCK_FILE, "installed " . date('c') . "\n") !== false;
            }
        } catch (\Throwable $e) {
            error_log('[SD install] ' . $e->getMessage());
            $error = 'Install failed: ' . $e->getMessage();
        }
    }
}

$csrf = Auth::csrfToken();
admin_header('Setup', false);
?>
<main class="authWrap">
  <div class="authCard installCard">
    <div class="authBrand">Shree Digitals</div>

    <?php if ($done): ?>
      <h1>Backend is ready</h1>
      <div class="alert ok">Tables created and admin account added. You can now sign in.</div>
      <?php if (!$lockWritten): ?>
        <div class="alert info"><strong>Important:</strong> the lock file could not be written. Delete <code>admin/install.php</code> from the server now.</div>
      <?php else: ?>
        <div class="alert info">Now delete <code>admin/install.php</code> from the server. Also change <code>setup.key</code> in <code>config/config.php</code>.</div>
      <?php endif; ?>
      <a class="btn primary" href="login.php">Go to login</a>

    <?php elseif ($lockExists): ?>
      <h1>Already installed</h1>
      <div class="alert info">The backend is already set up. Delete <code>admin/install.php</code> from the server and use the login page.</div>
      <a class="btn primary" href="login.php">Go to login</a>

    <?php elseif ($dbError !== ''): ?>
      <h1>Database error</h1>
      <div class="alert err"><?= sd_h($dbError) ?></div>
      <ol class="steps">
        <li>Create a MySQL database and user in Hostinger hPanel.</li>
        <li>Put those details in <code>config/config.php</code> under <code>db</code>.</li>
        <li>Reload this page.</li>
      </ol>

    <?php else: ?>
      <h1>Backend setup</h1>
      <p class="muted">This runs once. It creates the database tables and your admin login.</p>

      <?php if ($error !== ''): ?>
        <div class="alert err" role="alert"><?= sd_h($error) ?></div>
      <?php endif; ?>

      <form method="post" action="install.php" class="authForm" autocomplete="off">
        <input type="hidden" name="csrf" value="<?= sd_h($csrf) ?>">
        <label><span>Setup key (from config.php)</span>
          <input type="password" name="setup_key" required autocomplete="off">
        </label>
        <label><span>Admin username</span>
          <input type="text" name="username" required maxlength="60" pattern="[A-Za-z0-9._\-]{3,60}" autocomplete="username" value="<?= sd_h($_POST['username'] ?? '') ?>">
        </label>
        <label><span>Admin password (min 8 characters)</span>
          <input type="password" name="password" required minlength="8" autocomplete="new-password">
        </label>
        <label><span>Repeat password</span>
          <input type="password" name="password_confirm" required minlength="8" autocomplete="new-password">
        </label>
        <button class="btn primary" type="submit">Run setup</button>
      </form>
      <p class="footNote">Tables created: <code>admin_users</code>, <code>inquiries</code></p>
    <?php endif; ?>
  </div>
</main>
<?php admin_footer(); ?>
