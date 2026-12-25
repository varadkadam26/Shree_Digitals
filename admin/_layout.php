<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

function admin_header(string $title, bool $nav = true): void
{
    $site = 'Shree Digitals';
    try {
        $site = (string)(sd_config()['site']['name'] ?? $site);
    } catch (\Throwable $e) {
        // Fall back to the default site name.
    }

    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= sd_h($title) ?> - <?= sd_h($site) ?> Admin</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<?php if ($nav && \Sd\Auth::check()): ?>
<header class="topbar">
  <a class="brand" href="index.php"><span class="logo">S</span><?= sd_h($site) ?> <em>Admin</em></a>
  <nav class="topnav">
    <a href="../book-library.html" target="_blank" rel="noopener">View website</a>
    <span class="who"><?= sd_h((string)($_SESSION['admin_username'] ?? '')) ?></span>
    <form method="post" action="logout.php">
      <input type="hidden" name="csrf" value="<?= sd_h(\Sd\Auth::csrfToken()) ?>">
      <button type="submit" class="btn ghost">Log out</button>
    </form>
  </nav>
</header>
<?php endif; ?>
<?php
}

function admin_footer(): void
{
    ?></body>
</html><?php
}

/**
 * Stop if config/config.php is missing and show setup steps.
 */
function admin_require_config(): void
{
    try {
        sd_config();
    } catch (\Throwable $e) {
        admin_config_error();
    }
}

function admin_config_error(): void
{
    http_response_code(500);
    admin_header('Setup required', false);
    ?>
<main class="authWrap">
  <div class="authCard">
    <div class="authBrand">Shree Digitals</div>
    <h1>Setup required</h1>
    <p class="muted">The backend is not configured yet.</p>
    <ol class="steps">
      <li>Copy <code>config/config.example.php</code> to <code>config/config.php</code>.</li>
      <li>Fill in your database and SMTP details in <code>config/config.php</code>.</li>
      <li>Open <a href="install.php">install.php</a> to create the tables and the admin account.</li>
    </ol>
  </div>
</main>
<?php
    admin_footer();
    exit;
}
