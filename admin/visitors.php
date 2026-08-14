<?php
/**
 * Admin - Visitor list, approve, reject, add, delete
 */
require_once dirname(__DIR__) . '/includes/init.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/helpers.php';
require_once INCLUDES_PATH . '/MailService.php';
require_once INCLUDES_PATH . '/LogService.php';
require_once INCLUDES_PATH . '/QRHelper.php';

Auth::requireLogin();

$pdo = Database::getInstance();
$log = new LogService($pdo);
$mailer = new MailService();
$lang = Language::all();

// Actions: add, approve, reject, delete (approve/reject/delete require admin or security)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Session::validateCsrf()) {
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['approve', 'reject', 'delete'], true) && !Auth::canManageVisitors()) {
        Session::set('flash_error', 'access_denied');
        header('Location: ' . APP_URL . '/admin/visitors.php');
        exit;
    }
    if ($action === 'approve' && isset($_POST['id'])) {
        $id = (int) $_POST['id'];
        $stmt = $pdo->prepare('SELECT v.*, u.full_name AS host_name FROM visitors v LEFT JOIN users u ON v.host_id = u.id WHERE v.id = ?');
        $stmt->execute([$id]);
        $v = $stmt->fetch();
        if ($v && $v['status'] === 'pending') {
            $qrData = QRHelper::generateForVisitor($id);
            $qrLink = QRHelper::getQRImageUrl($qrData['token'], 200);
            $pdo->prepare('UPDATE visitors SET status = ?, approved_by = ?, approved_at = NOW(), qr_code_link = ?, qr_token = ? WHERE id = ?')
                ->execute(['approved', Auth::id(), $qrLink, $qrData['token'], $id]);
            $mailer->sendApprovalEmail($v['email'], $v['full_name'], $v['visit_date'], $v['host_name'] ?? 'N/A', $qrLink);
            $log->log(Auth::id(), 'approve_visitor', 'Approved visitor: ' . $v['full_name']);
            Session::set('flash_message', 'Visitor approved.');
        }
    } elseif ($action === 'reject' && isset($_POST['id'])) {
        $id = (int) $_POST['id'];
        $reason = trim($_POST['rejection_reason'] ?? '');
        $stmt = $pdo->prepare('SELECT v.*, u.full_name AS host_name FROM visitors v LEFT JOIN users u ON v.host_id = u.id WHERE v.id = ?');
        $stmt->execute([$id]);
        $v = $stmt->fetch();
        if ($v && $v['status'] === 'pending') {
            $pdo->prepare('UPDATE visitors SET status = ?, rejection_reason = ?, approved_by = ?, approved_at = NOW() WHERE id = ?')
                ->execute(['rejected', $reason, Auth::id(), $id]);
            $mailer->sendRejectionEmail($v['email'], $v['full_name'], $v['visit_date'], $v['host_name'] ?? 'N/A', $reason);
            $log->log(Auth::id(), 'reject_visitor', 'Rejected visitor: ' . $v['full_name']);
            Session::set('flash_message', 'Visitor rejected.');
        }
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        $id = (int) $_POST['id'];
        $stmt = $pdo->prepare('SELECT full_name FROM visitors WHERE id = ?');
        $stmt->execute([$id]);
        $v = $stmt->fetch();
        if ($v) {
            $pdo->prepare('DELETE FROM visitors WHERE id = ?')->execute([$id]);
            $log->log(Auth::id(), 'delete_visitor', 'Deleted visitor: ' . $v['full_name']);
            Session::set('flash_message', 'Visitor deleted.');
        }
    } elseif ($action === 'add') {
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $idNumber = trim($_POST['id_number'] ?? '');
        $company = trim($_POST['company'] ?? '');
        $purpose = trim($_POST['purpose'] ?? '');
        $hostId = !empty($_POST['host_id']) ? (int) $_POST['host_id'] : null;
        $visitDate = trim($_POST['visit_date'] ?? date('Y-m-d'));
        if ($name && $email && $idNumber && $visitDate) {
            $stmt = $pdo->prepare('INSERT INTO visitors (full_name, email, phone, id_number, company, purpose, host_id, visit_date, status) VALUES (?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$name, $email, $phone ?: null, $idNumber, $company ?: null, $purpose ?: null, $hostId, $visitDate, 'pending']);
            $visitorId = (int) $pdo->lastInsertId();
            $qrData = QRHelper::generateForVisitor($visitorId);
            $qrLink = QRHelper::getQRImageUrl($qrData['token'], 200);
            $pdo->prepare('UPDATE visitors SET qr_token = ?, qr_code_link = ? WHERE id = ?')->execute([$qrData['token'], $qrLink, $visitorId]);
            $log->log(Auth::id(), 'add_visitor', 'Added visitor: ' . $name);
            Session::set('flash_message', 'Visitor added.');
        }
    }
    header('Location: ' . APP_URL . '/admin/visitors.php');
    exit;
}

$hosts = $pdo->query('SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name')->fetchAll();
$visitors = $pdo->query("
  SELECT v.*, u.full_name AS host_name
  FROM visitors v
  LEFT JOIN users u ON v.host_id = u.id
  ORDER BY v.created_at DESC
")->fetchAll();

$pageTitle = $lang['visitors'];
$currentPage = 'visitors';
include dirname(__DIR__) . '/includes/layout_admin.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <h1 class="page-title mb-0"><?= e($lang['visitor_list']) ?></h1>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addVisitorModal"><?= e($lang['add_visitor']) ?></button>
</div>
<?php $canManage = Auth::canManageVisitors(); ?>

<div class="card">
  <div class="card-body">
    <table id="visitorsTable" class="table table-striped table-hover">
      <thead>
        <tr>
          <th><?= e($lang['name']) ?></th>
          <th><?= e($lang['email']) ?></th>
          <th><?= e($lang['id_number']) ?></th>
          <th><?= e($lang['host']) ?></th>
          <th><?= e($lang['visit_date']) ?></th>
          <th><?= e($lang['status']) ?></th>
          <th><?= e($lang['actions']) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($visitors as $v): ?>
        <tr>
          <td><?= e($v['full_name']) ?></td>
          <td><?= e($v['email']) ?></td>
          <td><?= e($v['id_number']) ?></td>
          <td><?= e($v['host_name'] ?? '-') ?></td>
          <td><?= e($v['visit_date']) ?></td>
          <td><span class="badge bg-<?= $v['status'] === 'checked_in' ? 'success' : ($v['status'] === 'checked_out' ? 'secondary' : ($v['status'] === 'rejected' ? 'danger' : 'warning')) ?>"><?= e($lang[$v['status']] ?? $v['status']) ?></span></td>
          <td>
            <a href="<?= e(APP_URL) ?>/admin/visitor_detail.php?id=<?= (int)$v['id'] ?>" class="btn btn-sm btn-outline-secondary me-1"><?= e($lang['view']) ?></a>
            <a href="<?= e(APP_URL) ?>/badge.php?id=<?= (int)$v['id'] ?>" class="btn btn-sm btn-outline-primary me-1" target="_blank"><?= e($lang['badge'] ?? 'Badge') ?></a>
            <?php if ($canManage): ?>
              <?php if ($v['status'] === 'pending'): ?>
              <form method="post" class="d-inline" onsubmit="return confirm('<?= e($lang['approve']) ?>?');">
                <input type="hidden" name="<?= e(CSRF_TOKEN_NAME) ?>" value="<?= e(Session::csrfToken()) ?>">
                <input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                <button type="submit" class="btn btn-sm btn-success"><?= e($lang['approve']) ?></button>
              </form>
              <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal" data-id="<?= (int)$v['id'] ?>"><?= e($lang['reject']) ?></button>
              <?php endif; ?>
              <form method="post" class="d-inline" onsubmit="return confirm('<?= e($lang['confirm_delete']) ?>');">
                <input type="hidden" name="<?= e(CSRF_TOKEN_NAME) ?>" value="<?= e(Session::csrfToken()) ?>">
                <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger"><?= e($lang['delete']) ?></button>
              </form>
            <?php else: ?>
              —
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Visitor Modal -->
<div class="modal fade" id="addVisitorModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="<?= e(CSRF_TOKEN_NAME) ?>" value="<?= e(Session::csrfToken()) ?>">
        <input type="hidden" name="action" value="add">
        <div class="modal-header">
          <h5 class="modal-title"><?= e($lang['add_visitor']) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2"><label class="form-label"><?= e($lang['full_name']) ?> *</label><input type="text" name="full_name" class="form-control" required></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['email']) ?> *</label><input type="email" name="email" class="form-control" required></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['phone']) ?></label><input type="text" name="phone" class="form-control"></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['id_number']) ?> *</label><input type="text" name="id_number" class="form-control" required></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['company']) ?></label><input type="text" name="company" class="form-control"></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['purpose']) ?></label><input type="text" name="purpose" class="form-control"></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['host']) ?></label><select name="host_id" class="form-select"><option value="">--</option><?php foreach ($hosts as $h): ?><option value="<?= (int)$h['id'] ?>"><?= e($h['full_name']) ?></option><?php endforeach; ?></select></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['visit_date']) ?> *</label><input type="date" name="visit_date" class="form-control" value="<?= e(date('Y-m-d')) ?>" required></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= e($lang['cancel']) ?></button>
          <button type="submit" class="btn btn-primary"><?= e($lang['save']) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" id="rejectForm">
        <input type="hidden" name="<?= e(CSRF_TOKEN_NAME) ?>" value="<?= e(Session::csrfToken()) ?>">
        <input type="hidden" name="action" value="reject">
        <input type="hidden" name="id" id="rejectId" value="">
        <div class="modal-header">
          <h5 class="modal-title"><?= e($lang['reject']) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label class="form-label"><?= e($lang['rejection_reason']) ?></label>
          <input type="text" name="rejection_reason" class="form-control">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= e($lang['cancel']) ?></button>
          <button type="submit" class="btn btn-danger"><?= e($lang['reject']) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('rejectModal').addEventListener('show.bs.modal', function(e) {
  var id = e.relatedTarget.getAttribute('data-id');
  document.getElementById('rejectId').value = id || '';
});
$('#visitorsTable').DataTable({ order: [[4, 'desc']], pageLength: 25 });
</script>
<?php include dirname(__DIR__) . '/includes/layout_footer.php'; ?>
