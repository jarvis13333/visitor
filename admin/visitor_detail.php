<?php
/**
 * Visitor detail - single visitor full info (view only)
 */
require_once dirname(__DIR__) . '/includes/init.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/helpers.php';

Auth::requireLogin();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    Session::set('flash_error', 'access_denied');
    header('Location: ' . APP_URL . '/admin/visitors.php');
    exit;
}

$pdo = Database::getInstance();
$stmt = $pdo->prepare("
  SELECT v.*, u.full_name AS host_name,
    approver.full_name AS approved_by_name
  FROM visitors v
  LEFT JOIN users u ON v.host_id = u.id
  LEFT JOIN users approver ON v.approved_by = approver.id
  WHERE v.id = ?
");
$stmt->execute([$id]);
$v = $stmt->fetch();

if (!$v) {
    Session::set('flash_error', 'no_records');
    header('Location: ' . APP_URL . '/admin/visitors.php');
    exit;
}

$lang = Language::all();
$pageTitle = $lang['visitor_detail'] ?? 'Visitor Detail';
$currentPage = 'visitors';
include dirname(__DIR__) . '/includes/layout_admin.php';

$statusClass = $v['status'] === 'checked_in' ? 'success' : ($v['status'] === 'checked_out' ? 'secondary' : ($v['status'] === 'rejected' ? 'danger' : 'warning'));
?>
<h1 class="page-title"><?= e($lang['visitor_detail'] ?? 'Visitor Detail') ?></h1>
<div class="mb-3">
  <a href="<?= e(APP_URL) ?>/admin/visitors.php" class="btn btn-outline-secondary btn-sm"><?= e($lang['back']) ?></a>
  <a href="<?= e(APP_URL) ?>/badge.php?id=<?= (int)$v['id'] ?>" class="btn btn-outline-primary btn-sm ms-2" target="_blank"><?= e($lang['badge']) ?></a>
</div>

<div class="card">
  <div class="card-body">
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['name']) ?></div>
      <div class="col-md-9"><strong><?= e($v['full_name']) ?></strong></div>
    </div>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['email']) ?></div>
      <div class="col-md-9"><?= e($v['email']) ?></div>
    </div>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['phone']) ?></div>
      <div class="col-md-9"><?= e($v['phone'] ?: '—') ?></div>
    </div>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['id_number']) ?></div>
      <div class="col-md-9"><?= e($v['id_number']) ?></div>
    </div>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['company']) ?></div>
      <div class="col-md-9"><?= e($v['company'] ?: '—') ?></div>
    </div>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['purpose']) ?></div>
      <div class="col-md-9"><?= e($v['purpose'] ?: '—') ?></div>
    </div>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['host']) ?></div>
      <div class="col-md-9"><?= e($v['host_name'] ?? '—') ?></div>
    </div>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['visit_date']) ?></div>
      <div class="col-md-9"><?= e($v['visit_date']) ?></div>
    </div>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['status']) ?></div>
      <div class="col-md-9"><span class="badge bg-<?= $statusClass ?>"><?= e($lang[$v['status']] ?? $v['status']) ?></span></div>
    </div>
    <?php if ($v['check_in']): ?>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['check_in'] ?? 'Check-in time') ?></div>
      <div class="col-md-9"><?= e($v['check_in']) ?></div>
    </div>
    <?php endif; ?>
    <?php if ($v['check_out']): ?>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['check_out'] ?? 'Check-out time') ?></div>
      <div class="col-md-9"><?= e($v['check_out']) ?></div>
    </div>
    <?php endif; ?>
    <?php if ($v['status'] === 'rejected' && $v['rejection_reason']): ?>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['rejection_reason']) ?></div>
      <div class="col-md-9 text-danger"><?= e($v['rejection_reason']) ?></div>
    </div>
    <?php endif; ?>
    <?php if ($v['approved_at']): ?>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['approved_at'] ?? 'Approved at') ?></div>
      <div class="col-md-9"><?= e($v['approved_at']) ?><?= !empty($v['approved_by_name']) ? ' (' . e($lang['approved_by'] ?? 'by') . ' ' . e($v['approved_by_name']) . ')' : '' ?></div>
    </div>
    <?php endif; ?>
    <div class="row mb-2">
      <div class="col-md-3 text-muted"><?= e($lang['created_at']) ?></div>
      <div class="col-md-9"><?= e($v['created_at']) ?></div>
    </div>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/layout_footer.php'; ?>
