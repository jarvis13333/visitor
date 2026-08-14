<?php
/**
 * Visitor Badge - printable badge with QR code, photo, company, date, status
 * Access: ?id=123 (requires login) or ?t=TOKEN (no login, for visitor self-view)
 */
require_once __DIR__ . '/includes/init.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/helpers.php';
require_once INCLUDES_PATH . '/QRHelper.php';

$pdo = Database::getInstance();
$v = null;
$byToken = false;

$token = trim((string) ($_GET['t'] ?? ''));
if ($token !== '') {
    $stmt = $pdo->prepare('SELECT v.*, u.full_name AS host_name FROM visitors v LEFT JOIN users u ON v.host_id = u.id WHERE v.qr_token = ? LIMIT 1');
    $stmt->execute([$token]);
    $v = $stmt->fetch();
    $byToken = (bool) $v;
}
if (!$v) {
    Auth::requireLogin();
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    if ($id <= 0) {
        header('Location: ' . APP_URL . '/admin/visitors.php');
        exit;
    }
    $stmt = $pdo->prepare('SELECT v.*, u.full_name AS host_name FROM visitors v LEFT JOIN users u ON v.host_id = u.id WHERE v.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $v = $stmt->fetch();
    if (!$v) {
        header('Location: ' . APP_URL . '/admin/visitors.php');
        exit;
    }
}

$id = (int) $v['id'];

$lang = Language::all();
$qrContent = !empty($v['qr_token']) ? $v['qr_token'] : ('V-' . $id);
$qrUrl = QRHelper::getQRImageUrl($qrContent, 100);
$photoUrl = !empty($v['photo']) ? (strpos($v['photo'], 'http') === 0 ? $v['photo'] : rtrim(APP_URL, '/') . '/' . ltrim($v['photo'], '/')) : null;
$statusLabel = $lang[$v['status']] ?? $v['status'];
$statusClass = $v['status'] === 'checked_in' ? 'badge-checkedin' : ($v['status'] === 'checked_out' ? 'badge-checkedout' : 'badge-registered');
?>
<!DOCTYPE html>
<html lang="<?= e(Language::getCurrent()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($lang['visitor_badge'] ?? 'Visitor Badge') ?> - <?= e($v['full_name']) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(APP_URL) ?>/assets/css/style.css" rel="stylesheet">
  <style>
    .badge-card { max-width: 380px; margin: 0 auto; border: 2px solid #dee2e6; border-radius: 12px; overflow: hidden; }
    .badge-header { background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%); color: #fff; padding: 12px 16px; font-weight: 600; }
    .badge-body { padding: 20px; }
    .badge-photo { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; background: #e9ecef; }
    .badge-qr { width: 100px; height: 100px; object-fit: contain; }
    .badge-registered { background-color: #ffc107; color: #000; }
    .badge-checkedin { background-color: #198754; color: #fff; }
    .badge-checkedout { background-color: #6c757d; color: #fff; }
    @media print {
      .no-print, .btn, nav, .no-print * { display: none !important; }
      body { background: #fff; }
      .badge-card { box-shadow: none; border: 1px solid #000; }
    }
  </style>
</head>
<body class="bg-light">
  <nav class="navbar navbar-expand navbar-custom shadow-sm no-print">
    <div class="container-fluid">
      <a class="navbar-brand text-body-custom" href="<?= e($byToken ? APP_URL . '/checkin.php' : APP_URL . '/admin/index.php') ?>"><?= e(APP_NAME) ?></a>
      <ul class="navbar-nav ms-auto">
        <?php if ($byToken): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(APP_URL) ?>/checkin.php"><?= e($lang['visitor_checkin'] ?? 'Check-in') ?></a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(APP_URL) ?>/admin/visitors.php"><?= e($lang['visitor_list']) ?></a></li>
        <?php endif; ?>
        <li class="nav-item">
          <button type="button" class="btn btn-primary btn-sm" onclick="window.print();"><?= e($lang['print'] ?? 'Print') ?></button>
        </li>
      </ul>
    </div>
  </nav>

  <div class="container py-4">
    <div class="badge-card shadow-sm">
      <div class="badge-header"><?= e(APP_NAME) ?> — <?= e($lang['visitor_badge'] ?? 'Visitor Badge') ?></div>
      <div class="badge-body">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <div class="d-flex align-items-center gap-3">
            <?php if ($photoUrl): ?>
              <img src="<?= e($photoUrl) ?>" alt="" class="badge-photo">
            <?php else: ?>
              <div class="badge-photo d-flex align-items-center justify-content-center text-muted fw-bold" style="font-size:1.5rem"><?= e(mb_substr($v['full_name'], 0, 1)) ?></div>
            <?php endif; ?>
            <div>
              <h5 class="mb-1"><?= e($v['full_name']) ?></h5>
              <?php if (!empty($v['company'])): ?>
                <div class="text-muted small"><?= e($v['company']) ?></div>
              <?php endif; ?>
              <div class="mt-1"><span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span></div>
            </div>
          </div>
          <?php if ($qrUrl): ?>
            <img src="<?= e($qrUrl) ?>" alt="QR" class="badge-qr">
          <?php else: ?>
            <div class="badge-qr bg-light border d-flex align-items-center justify-content-center small text-muted">QR N/A</div>
          <?php endif; ?>
        </div>
        <hr>
        <div class="small">
          <div><strong><?= e($lang['visit_date']) ?>:</strong> <?= e($v['visit_date']) ?></div>
          <?php if (!empty($v['host_name'])): ?>
            <div><strong><?= e($lang['host']) ?>:</strong> <?= e($v['host_name']) ?></div>
          <?php endif; ?>
          <?php if (!empty($v['purpose'])): ?>
            <div><strong><?= e($lang['purpose']) ?>:</strong> <?= e($v['purpose']) ?></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
