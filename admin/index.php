<?php
/**
 * Admin Dashboard
 */
require_once dirname(__DIR__) . '/includes/init.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/helpers.php';

Auth::requireLogin();

$pdo = Database::getInstance();
$lang = Language::all();

// Stats
$stmt = $pdo->query('SELECT COUNT(*) FROM visitors');
$totalVisitors = (int) $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM visitors WHERE status = 'pending'");
$pending = (int) $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM visitors WHERE status = 'approved'");
$approved = (int) $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM visitors WHERE status = 'rejected'");
$rejected = (int) $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM visitors WHERE visit_date = CURDATE()");
$todayVisits = (int) $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM visitors WHERE status = 'checked_in'");
$currentInside = (int) $stmt->fetchColumn();

// Recent check-ins (today, ordered by check_in desc)
$recentCheckins = $pdo->query("
  SELECT id, full_name, company, check_in, status
  FROM visitors
  WHERE check_in IS NOT NULL AND DATE(check_in) = CURDATE()
  ORDER BY check_in DESC
  LIMIT 10
")->fetchAll();

$pageTitle = $lang['dashboard'];
$currentPage = 'dashboard';
include dirname(__DIR__) . '/includes/layout_admin.php';
?>
<h1 class="page-title"><?= e($lang['dashboard']) ?></h1>
<div class="row g-4">
  <div class="col-md-3">
    <div class="card stat-card stat-accent-primary">
      <div class="card-body">
        <div class="stat-label"><?= e($lang['total_visitors']) ?></div>
        <div class="stat-value"><?= e((string)$totalVisitors) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card stat-card stat-accent-success">
      <div class="card-body">
        <div class="stat-label"><?= e($lang['current_inside'] ?? 'Currently Inside') ?></div>
        <div class="stat-value"><?= e((string)$currentInside) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card stat-card stat-accent-info">
      <div class="card-body">
        <div class="stat-label"><?= e($lang['today_visits']) ?></div>
        <div class="stat-value"><?= e((string)$todayVisits) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card stat-card stat-accent-warning">
      <div class="card-body">
        <div class="stat-label"><?= e($lang['pending']) ?></div>
        <div class="stat-value"><?= e((string)$pending) ?></div>
      </div>
    </div>
  </div>
</div>
<div class="row mt-4">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><?= e($lang['recent_checkins'] ?? 'Recent check-ins') ?></span>
        <a href="<?= e(APP_URL) ?>/admin/visitors.php" class="btn btn-sm btn-outline-primary"><?= e($lang['visitor_list']) ?></a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($recentCheckins)): ?>
          <p class="text-muted mb-0 p-3"><?= e($lang['no_recent_checkins'] ?? 'No check-ins today.') ?></p>
        <?php else: ?>
          <ul class="list-group list-group-flush">
            <?php foreach ($recentCheckins as $r): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-1">
                <div>
                  <strong><?= e($r['full_name']) ?></strong>
                  <?php if (!empty($r['company'])): ?> <span class="text-muted">— <?= e($r['company']) ?></span><?php endif; ?>
                </div>
                <div class="d-flex align-items-center gap-2">
                  <span class="badge bg-<?= $r['status'] === 'checked_in' ? 'success' : ($r['status'] === 'checked_out' ? 'secondary' : 'warning') ?>"><?= e($lang[$r['status']] ?? $r['status']) ?></span>
                  <small class="text-muted"><?= e($r['check_in']) ?></small>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card">
      <div class="card-body text-center">
        <p class="mb-2"><?= e($lang['scan_qr'] ?? 'Scan visitor QR') ?></p>
        <a href="<?= e(APP_URL) ?>/scan.php" class="btn btn-primary"><?= e($lang['open_scanner'] ?? 'Open scanner') ?></a>
      </div>
    </div>
  </div>
</div>
<div class="mt-3">
  <a href="<?= e(APP_URL) ?>/admin/visitors.php" class="btn btn-outline-primary"><?= e($lang['visitor_list']) ?></a>
</div>
<?php include dirname(__DIR__) . '/includes/layout_footer.php'; ?>
