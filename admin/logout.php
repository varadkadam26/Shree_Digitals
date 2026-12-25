<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

\Sd\Auth::start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && \Sd\Auth::csrfValid($_POST['csrf'] ?? null)) {
    \Sd\Auth::logout();
    header('Location: login.php');
    exit;
}

header('Location: ' . (\Sd\Auth::check() ? 'index.php' : 'login.php'));
exit;
