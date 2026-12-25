<?php
declare(strict_types=1);

use Sd\Auth;
use Sd\Database;

require_once __DIR__ . '/_layout.php';
admin_require_config();
Auth::requireAdmin();

try {
    $pdo = Database::pdo();
} catch (\Throwable $e) {
    error_log('[SD admin] ' . $e->getMessage());
    http_response_code(500);
    admin_header('Database error');
    ?>
    <main class="dash">
      <div class="dashHead"><div><h1>Enquiries</h1></div></div>
      <div class="alert err">Could not connect to the database. Check the <code>db</code> settings in <code>config/config.php</code>.</div>
      <p><a class="btn ghost" href="../book-library.html">Back to website</a></p>
    </main>
    <?php
    admin_footer();
    exit;
}

$allowedFilters = ['all', 'new', 'read', 'replied'];

/* Handle status / delete actions (POST + redirect). */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $filter = (string)($_POST['filter'] ?? 'all');
    if (!in_array($filter, $allowedFilters, true)) {
        $filter = 'all';
    }
    $page = max(1, (int)($_POST['page'] ?? 1));

    if (!Auth::csrfValid($_POST['csrf'] ?? null)) {
        $_SESSION['flash'] = ['err', 'Security check failed. Nothing was changed.'];
    } else {
        $action = (string)($_POST['action'] ?? '');
        $id = (int)($_POST['id'] ?? 0);

        try {
            if ($action === 'status' && $id > 0) {
                $newStatus = (string)($_POST['status'] ?? '');
                if (!in_array($newStatus, ['new', 'read', 'replied'], true)) {
                    $_SESSION['flash'] = ['err', 'Unknown status.'];
                } else {
                    $stmt = $pdo->prepare('UPDATE inquiries SET status = ? WHERE id = ?');
                    $stmt->execute([$newStatus, $id]);
                    $_SESSION['flash'] = $stmt->rowCount() > 0
                        ? ['ok', 'Enquiry #' . $id . ' marked as ' . $newStatus . '.']
                        : ['err', 'Enquiry not found.'];
                }
            } elseif ($action === 'delete' && $id > 0) {
                $stmt = $pdo->prepare('DELETE FROM inquiries WHERE id = ?');
                $stmt->execute([$id]);
                $_SESSION['flash'] = $stmt->rowCount() > 0
                    ? ['ok', 'Enquiry #' . $id . ' deleted.']
                    : ['err', 'Enquiry not found.'];
            } else {
                $_SESSION['flash'] = ['err', 'Unknown action.'];
            }
        } catch (\Throwable $e) {
            error_log('[SD admin action] ' . $e->getMessage());
            $_SESSION['flash'] = ['err', 'The action failed. Please try again.'];
        }
    }

    $qs = [];
    if ($filter !== 'all') {
        $qs['status'] = $filter;
    }
    if ($page > 1) {
        $qs['page'] = $page;
    }
    header('Location: index.php' . ($qs !== [] ? '?' . http_build_query($qs) : ''));
    exit;
}

/* Read list data. */
$filter = (string)($_GET['status'] ?? 'all');
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

$counts = ['all' => 0, 'new' => 0, 'read' => 0, 'replied' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) AS c FROM inquiries GROUP BY status') as $r) {
    if (isset($counts[(string)$r['status']])) {
        $counts[(string)$r['status']] = (int)$r['c'];
    }
}
$counts['all'] = $counts['new'] + $counts['read'] + $counts['replied'];

$where = '';
$params = [];
if ($filter !== 'all') {
    $where = ' WHERE status = ?';
    $params[] = $filter;
}

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM inquiries' . $where);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
if ($page > $pages) {
    $page = $pages;
}
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    'SELECT * FROM inquiries' . $where . ' ORDER BY created_at DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$csrf = Auth::csrfToken();
$tabLabels = ['all' => 'All', 'new' => 'New', 'read' => 'Read', 'replied' => 'Replied'];

$tabUrl = static function (string $status): string {
    return 'index.php' . ($status !== 'all' ? '?' . http_build_query(['status' => $status]) : '');
};
$pageUrl = static function (int $p) use ($filter): string {
    $qs = [];
    if ($filter !== 'all') {
        $qs['status'] = $filter;
    }
    if ($p > 1) {
        $qs['page'] = $p;
    }
    return 'index.php' . ($qs !== [] ? '?' . http_build_query($qs) : '');
};

admin_header('Enquiries');
?>
<main class="dash">
  <div class="dashHead">
    <div>
      <h1>Enquiries</h1>
      <p><?= $counts['all'] ?> total &middot; <?= $counts['new'] ?> new</p>
    </div>
    <a class="btn ghost" href="../book-library.html" target="_blank" rel="noopener">Open website</a>
  </div>

  <?php if (is_array($flash) && count($flash) === 2): ?>
    <div class="alert <?= $flash[0] === 'ok' ? 'ok' : 'err' ?> flash" role="status"><?= sd_h($flash[1]) ?></div>
  <?php endif; ?>

  <nav class="tabs" aria-label="Filter enquiries">
    <?php foreach ($allowedFilters as $status): ?>
      <a class="tab<?= $filter === $status ? ' on' : '' ?>" href="<?= sd_h($tabUrl($status)) ?>">
        <?= sd_h($tabLabels[$status]) ?> <b><?= $counts[$status] ?></b>
      </a>
    <?php endforeach; ?>
  </nav>

  <?php if ($rows === []): ?>
    <div class="emptyCard">
      <b>No enquiries here yet</b>
      New messages from the website contact form will appear here.
    </div>
  <?php else: ?>
    <div class="qList">
      <?php foreach ($rows as $row): ?>
        <?php
          $id = (int)$row['id'];
          $status = (string)$row['status'];
          if (!in_array($status, ['new', 'read', 'replied'], true)) {
              $status = 'new';
          }
          $created = strtotime((string)$row['created_at']);
          $dateText = $created !== false ? date('d M Y, h:i A', $created) : (string)$row['created_at'];
          $phoneRaw = (string)$row['phone'];
          $phoneHref = preg_replace('/[^0-9+]/', '', $phoneRaw) ?? '';
          $mailSent = (int)$row['mail_sent'] === 1;
          $mailError = (string)$row['mail_error'];
        ?>
        <details class="qItem">
          <summary>
            <span class="qDot <?= sd_h($status) ?>" aria-hidden="true"></span>
            <span class="qName"><?= sd_h($row['name']) ?></span>
            <span class="qService"><?= sd_h($row['service'] !== '' ? $row['service'] : 'General') ?></span>
            <span class="qDate"><?= sd_h($dateText) ?></span>
            <span class="badge <?= sd_h($status) ?>"><?= sd_h(ucfirst($status)) ?></span>
          </summary>
          <div class="qBody">
            <div class="qMeta">
              <div>
                <small>Email</small>
                <a href="mailto:<?= sd_h(rawurlencode((string)$row['email'])) ?>"><?= sd_h($row['email']) ?></a>
              </div>
              <div>
                <small>Phone</small>
                <?php if ($phoneRaw !== ''): ?>
                  <a href="tel:<?= sd_h($phoneHref) ?>"><?= sd_h($phoneRaw) ?></a>
                <?php else: ?>
                  <span class="muted">Not given</span>
                <?php endif; ?>
              </div>
              <div>
                <small>Service</small>
                <span><?= sd_h($row['service'] !== '' ? $row['service'] : 'General') ?></span>
              </div>
              <div>
                <small>Received</small>
                <span><?= sd_h($dateText) ?></span>
              </div>
            </div>

            <div class="qMsg"><?= nl2br(sd_h($row['message'])) ?></div>

            <?php if ($mailSent): ?>
              <p class="qMail good">Email notification sent.</p>
            <?php elseif ($mailError === 'SMTP is disabled or not configured.'): ?>
              <p class="qMail">Email notification not sent: SMTP is not configured yet.</p>
            <?php else: ?>
              <p class="qMail bad">Email notification failed: <?= sd_h($mailError !== '' ? $mailError : 'Unknown error.') ?></p>
            <?php endif; ?>

            <div class="qActions">
              <?php if ($status !== 'read'): ?>
                <form method="post" action="index.php">
                  <input type="hidden" name="csrf" value="<?= sd_h($csrf) ?>">
                  <input type="hidden" name="action" value="status">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <input type="hidden" name="status" value="read">
                  <input type="hidden" name="filter" value="<?= sd_h($filter) ?>">
                  <input type="hidden" name="page" value="<?= $page ?>">
                  <button class="btn ghost small" type="submit">Mark as read</button>
                </form>
              <?php endif; ?>

              <?php if ($status !== 'replied'): ?>
                <form method="post" action="index.php">
                  <input type="hidden" name="csrf" value="<?= sd_h($csrf) ?>">
                  <input type="hidden" name="action" value="status">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <input type="hidden" name="status" value="replied">
                  <input type="hidden" name="filter" value="<?= sd_h($filter) ?>">
                  <input type="hidden" name="page" value="<?= $page ?>">
                  <button class="btn ghost small" type="submit">Mark as replied</button>
                </form>
              <?php endif; ?>

              <?php if ($status !== 'new'): ?>
                <form method="post" action="index.php">
                  <input type="hidden" name="csrf" value="<?= sd_h($csrf) ?>">
                  <input type="hidden" name="action" value="status">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <input type="hidden" name="status" value="new">
                  <input type="hidden" name="filter" value="<?= sd_h($filter) ?>">
                  <input type="hidden" name="page" value="<?= $page ?>">
                  <button class="btn ghost small" type="submit">Mark as new</button>
                </form>
              <?php endif; ?>

              <form method="post" action="index.php" onsubmit="return confirm('Delete this enquiry? This cannot be undone.');">
                <input type="hidden" name="csrf" value="<?= sd_h($csrf) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="filter" value="<?= sd_h($filter) ?>">
                <input type="hidden" name="page" value="<?= $page ?>">
                <button class="btn danger small" type="submit">Delete</button>
              </form>
            </div>
          </div>
        </details>
      <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
      <nav class="pager" aria-label="Pages">
        <?php if ($page > 1): ?>
          <a href="<?= sd_h($pageUrl($page - 1)) ?>">&larr; Previous</a>
        <?php endif; ?>
        <span>Page <?= $page ?> of <?= $pages ?></span>
        <?php if ($page < $pages): ?>
          <a href="<?= sd_h($pageUrl($page + 1)) ?>">Next &rarr;</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</main>
<?php admin_footer(); ?>
