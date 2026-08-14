<?php
/**
 * Admin - Activity logs with search, pagination, filter
 */
require_once dirname(__DIR__) . '/includes/init.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/helpers.php';

Auth::requireLogin();
Auth::requireRole(['admin']); // activity log: admin only

$pdo = Database::getInstance();
$lang = Language::all();

$where = ['1=1'];
$params = [];
if (!empty($_GET['user_id'])) {
    $where[] = 'a.user_id = ?';
    $params[] = (int) $_GET['user_id'];
}
if (!empty($_GET['action'])) {
    $where[] = 'a.action = ?';
    $params[] = $_GET['action'];
}
if (!empty($_GET['date_from'])) {
    $where[] = 'DATE(a.created_at) >= ?';
    $params[] = $_GET['date_from'];
}
if (!empty($_GET['date_to'])) {
    $where[] = 'DATE(a.created_at) <= ?';
    $params[] = $_GET['date_to'];
}
$sql = "SELECT a.*, u.username, u.full_name FROM activity_logs a LEFT JOIN users u ON a.user_id = u.id WHERE " . implode(' AND ', $where) . " ORDER BY a.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$users = $pdo->query('SELECT id, username, full_name FROM users ORDER BY username')->fetchAll();
$actions = $pdo->query('SELECT DISTINCT action FROM activity_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = $lang['activity_log'];
$currentPage = 'activity_log';
include dirname(__DIR__) . '/includes/layout_admin.php';
?>

<h1 class="page-title"><?= e($lang['activity_logs']) ?></h1>

<form method="get" class="card mb-4">
  <div class="card-body">
    <div class="row g-2">
      <div class="col-md-2">
        <label class="form-label"><?= e($lang['user']) ?></label>
        <select name="user_id" class="form-select form-select-sm">
          <option value="">--</option>
          <?php foreach ($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (isset($_GET['user_id']) && $_GET['user_id'] == $u['id']) ? 'selected' : '' ?>><?= e($u['username']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label"><?= e($lang['action']) ?></label>
        <select name="action" class="form-select form-select-sm">
          <option value="">--</option>
          <?php foreach ($actions as $a): ?><option value="<?= e($a) ?>" <?= (isset($_GET['action']) && $_GET['action'] === $a) ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label"><?= e($lang['date']) ?> From</label>
        <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($_GET['date_from'] ?? '') ?>">
      </div>
      <div class="col-md-2">
        <label class="form-label"><?= e($lang['date']) ?> To</label>
        <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($_GET['date_to'] ?? '') ?>">
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <button type="submit" class="btn btn-primary btn-sm"><?= e($lang['filter']) ?></button>
      </div>
    </div>
  </div>
</form>

<div class="card">
  <div class="card-body">
    <table id="logTable" class="table table-striped table-hover">
      <thead>
        <tr>
          <th><?= e($lang['date']) ?></th>
          <th><?= e($lang['user']) ?></th>
          <th><?= e($lang['action']) ?></th>
          <th><?= e($lang['description']) ?></th>
          <th><?= e($lang['ip_address']) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $row): ?>
        <tr>
          <td><?= e($row['created_at']) ?></td>
          <td><?= e($row['username'] ?? $row['full_name'] ?? '-') ?></td>
          <td><?= e($row['action']) ?></td>
          <td><?= e($row['description']) ?></td>
          <td><?= e($row['ip_address']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>$('#logTable').DataTable({ order: [[0, 'desc']], pageLength: 25 });</script>
<?php include dirname(__DIR__) . '/includes/layout_footer.php'; ?>
