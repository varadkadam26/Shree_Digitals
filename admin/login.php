<?php
declare(strict_types=1);

use Sd\Auth;
use Sd\Database;

require_once __DIR__ . '/_layout.php';
admin_require_config();
Auth::start();

if (Auth::check()) {
    header('Location: index.php');
    exit;
}

$error = '';
$notInstalled = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!Auth::csrfValid($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Enter your username and password.';
    } else {
        try {
            [$ok, $message] = Auth::login($username, $password);
            if ($ok) {
                header('Location: index.php');
                exit;
            }
            $error = $message;
        } catch (\Throwable $e) {
            error_log('[SD login] ' . $e->getMessage());
            $error = 'Login is not available right now. Check the database setup in config/config.php.';
        }
    }
}

if ($error === '' || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    try {
        $notInstalled = !is_file(SD_LOCK_FILE) || !Database::isInstalled();
    } catch (\Throwable $e) {
        $notInstalled = false;
    }
}
$showInstallLink = $notInstalled && is_file(__DIR__ . '/install.php') && !is_file(SD_LOCK_FILE);
$csrf = Auth::csrfToken();

admin_header('Login', false);
?>
<main class="authWrap">
  <div class="authCard">
    <div class="authBrand">Shree Digitals</div>
    <h1>Admin Login</h1>
    <p class="muted">Sign in to view website enquiries.</p>

    <?php if ($showInstallLink): ?>
      <div class="alert info">Setup has not run yet. <a href="install.php">Open install.php</a> to create the database tables and admin account.</div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="alert err" role="alert"><?= sd_h($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" class="authForm">
      <input type="hidden" name="csrf" value="<?= sd_h($csrf) ?>">
      <label><span>Username</span>
        <input type="text" name="username" required maxlength="60" autocomplete="username" autofocus value="<?= sd_h($_POST['username'] ?? '') ?>">
      </label>
      <label><span>Password</span>
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <button class="btn primary" type="submit">Sign in</button>
    </form>
    <p class="footNote"><a href="../book-library.html">Back to website</a></p>
  </div>
</main>
<?php admin_footer(); ?>
