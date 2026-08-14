<?php
/**
 * Admin - Blacklist: add, list, remove
 */
require_once dirname(__DIR__) . '/includes/init.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/helpers.php';
require_once INCLUDES_PATH . '/LogService.php';

Auth::requireLogin();
Auth::requireRole(['admin', 'security']); // security can view only

$pdo = Database::getInstance();
$log = new LogService($pdo);
$lang = Language::all();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && Session::validateCsrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'add' && !Auth::canAddBlacklist()) {
        Session::set('flash_error', 'access_denied');
        header('Location: ' . APP_URL . '/admin/blacklist.php');
        exit;
    }
    if ($action === 'remove' && !Auth::canRemoveBlacklist()) {
        Session::set('flash_error', 'access_denied');
        header('Location: ' . APP_URL . '/admin/blacklist.php');
        exit;
    }
    if ($action === 'add') {
        $fullName = trim($_POST['full_name'] ?? '');
        $idNumber = trim($_POST['id_number'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        if ($fullName && $idNumber && $reason) {
            try {
                $stmt = $pdo->prepare('INSERT INTO blacklist (full_name, id_number, reason, added_by) VALUES (?,?,?,?)');
                $stmt->execute([$fullName, $idNumber, $reason, Auth::id()]);
                $log->log(Auth::id(), 'add_blacklist', 'Added to blacklist: ' . $fullName . ' (' . $idNumber . ')');
                Session::set('flash_message', 'Added to blacklist.');
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) Session::set('flash_error', 'ID number already in blacklist.');
                else Session::set('flash_error', 'Error adding to blacklist.');
            }
        }
    } elseif ($action === 'remove' && isset($_POST['id'])) {
        $id = (int) $_POST['id'];
        $stmt = $pdo->prepare('SELECT full_name, id_number FROM blacklist WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM blacklist WHERE id = ?')->execute([$id]);
            $log->log(Auth::id(), 'remove_blacklist', 'Removed from blacklist: ' . $row['full_name']);
            Session::set('flash_message', 'Removed from blacklist.');
        }
    }
    header('Location: ' . APP_URL . '/admin/blacklist.php');
    exit;
}

$list = $pdo->query("
  SELECT b.*, u.full_name AS added_by_name
  FROM blacklist b
  LEFT JOIN users u ON b.added_by = u.id
  ORDER BY b.created_at DESC
")->fetchAll();

$pageTitle = $lang['blacklist'];
$currentPage = 'blacklist';
include dirname(__DIR__) . '/includes/layout_admin.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <h1 class="page-title mb-0"><?= e($lang['blacklist_list']) ?></h1>
  <?php if (Auth::canAddBlacklist()): ?>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBlacklistModal"><?= e($lang['add_blacklist']) ?></button>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-body">
    <table id="blacklistTable" class="table table-striped table-hover">
      <thead>
        <tr>
          <th><?= e($lang['full_name']) ?></th>
          <th><?= e($lang['id_number']) ?></th>
          <th><?= e($lang['reason']) ?></th>
          <th><?= e($lang['added_by']) ?></th>
          <th><?= e($lang['created_at']) ?></th>
          <th><?= e($lang['actions']) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($list as $r): ?>
        <tr>
          <td><?= e($r['full_name']) ?></td>
          <td><?= e($r['id_number']) ?></td>
          <td><?= e($r['reason']) ?></td>
          <td><?= e($r['added_by_name'] ?? '-') ?></td>
          <td><?= e($r['created_at']) ?></td>
          <td>
            <?php if (Auth::canRemoveBlacklist()): ?>
            <form method="post" class="d-inline" onsubmit="return confirm('<?= e($lang['confirm_delete']) ?>');">
              <input type="hidden" name="<?= e(CSRF_TOKEN_NAME) ?>" value="<?= e(Session::csrfToken()) ?>">
              <input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger"><?= e($lang['remove']) ?></button>
            </form>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (Auth::canAddBlacklist()): ?>
<div class="modal fade" id="addBlacklistModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="<?= e(CSRF_TOKEN_NAME) ?>" value="<?= e(Session::csrfToken()) ?>">
        <input type="hidden" name="action" value="add">
        <div class="modal-header">
          <h5 class="modal-title"><?= e($lang['add_blacklist']) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2"><label class="form-label"><?= e($lang['full_name']) ?> *</label><input type="text" name="full_name" class="form-control" required></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['id_number']) ?> *</label><input type="text" name="id_number" class="form-control" required></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['reason']) ?> *</label><textarea name="reason" class="form-control" rows="2" required></textarea></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= e($lang['cancel']) ?></button>
          <button type="submit" class="btn btn-primary"><?= e($lang['save']) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>$('#blacklistTable').DataTable({ order: [[4, 'desc']], pageLength: 25 });</script>
<?php include dirname(__DIR__) . '/includes/layout_footer.php'; ?>
