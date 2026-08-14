<?php
/**
 * Admin - User management (security & staff accounts). Admin only.
 */
require_once dirname(__DIR__) . '/includes/init.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/helpers.php';
require_once INCLUDES_PATH . '/LogService.php';

Auth::requireLogin();
Auth::requireAdmin(); // only admin can manage users

$pdo = Database::getInstance();
$log = new LogService($pdo);
$lang = Language::all();

// POST: add or update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Session::validateCsrf()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $fullName = trim($_POST['full_name'] ?? '');
        $role = $_POST['role'] ?? 'staff';
        if (!in_array($role, ['security', 'staff'], true)) $role = 'staff';
        if ($username && $email && $password && $fullName) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, full_name, role) VALUES (?,?,?,?,?)');
                $stmt->execute([$username, $email, $hash, $fullName, $role]);
                $log->log(Auth::id(), 'add_user', 'Added user: ' . $username . ' (' . $role . ')');
                Session::set('flash_message', 'User added.');
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) Session::set('flash_error', 'Username or email already exists.');
                else Session::set('flash_error', 'Failed to add user.');
            }
        }
        header('Location: ' . APP_URL . '/admin/users.php');
        exit;
    }
    if ($action === 'update' && isset($_POST['id'])) {
        $id = (int) $_POST['id'];
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'staff';
        if (!in_array($role, ['admin', 'security', 'staff'], true)) $role = 'staff';
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $newPassword = $_POST['new_password'] ?? '';

        $stmt = $pdo->prepare('SELECT id, username, role FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $target = $stmt->fetch();
        if (!$target) {
            Session::set('flash_error', 'User not found.');
            header('Location: ' . APP_URL . '/admin/users.php');
            exit;
        }
        if ($target['role'] === 'admin' && $isActive === 0) {
            $count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
            if ($count <= 1) {
                Session::set('flash_error', 'Cannot deactivate the last admin.');
                header('Location: ' . APP_URL . '/admin/users.php');
                exit;
            }
        }
        $updates = ['full_name' => $fullName, 'email' => $email, 'role' => $role, 'is_active' => $isActive];
        if ($newPassword !== '') {
            $updates['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }
        $sql = 'UPDATE users SET full_name = ?, email = ?, role = ?, is_active = ?';
        $params = [$fullName, $email, $role, $isActive];
        if (isset($updates['password_hash'])) {
            $sql .= ', password_hash = ?';
            $params[] = $updates['password_hash'];
        }
        $sql .= ' WHERE id = ?';
        $params[] = $id;
        $pdo->prepare($sql)->execute($params);
        $log->log(Auth::id(), 'update_user', 'Updated user: ' . $target['username']);
        Session::set('flash_message', 'User updated.');
        header('Location: ' . APP_URL . '/admin/users.php');
        exit;
    }
}

$users = $pdo->query('SELECT id, username, email, full_name, role, is_active, last_login, created_at FROM users ORDER BY role, username')->fetchAll();

$pageTitle = $lang['users'];
$currentPage = 'users';
include dirname(__DIR__) . '/includes/layout_admin.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <h1 class="page-title mb-0"><?= e($lang['user_list']) ?></h1>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal"><?= e($lang['add_user']) ?></button>
</div>

<div class="card">
  <div class="card-body">
    <table id="usersTable" class="table table-striped table-hover">
      <thead>
        <tr>
          <th><?= e($lang['username']) ?></th>
          <th><?= e($lang['full_name']) ?></th>
          <th><?= e($lang['email']) ?></th>
          <th><?= e($lang['status']) ?></th>
          <th>Role</th>
          <th><?= e($lang['last_login']) ?></th>
          <th><?= e($lang['actions']) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['username']) ?></td>
          <td><?= e($u['full_name']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><span class="badge bg-<?= $u['is_active'] ? 'success' : 'secondary' ?>"><?= $u['is_active'] ? e($lang['is_active']) : e($lang['inactive']) ?></span></td>
          <td><?= e($lang['role_' . $u['role']] ?? $u['role']) ?></td>
          <td><?= e($u['last_login'] ?? '-') ?></td>
          <td>
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUserModal"
              data-id="<?= (int)$u['id'] ?>"
              data-username="<?= e($u['username']) ?>"
              data-full_name="<?= e($u['full_name']) ?>"
              data-email="<?= e($u['email']) ?>"
              data-role="<?= e($u['role']) ?>"
              data-is_active="<?= (int)$u['is_active'] ?>"><?= e($lang['edit']) ?></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add User Modal (security/staff only) -->
<div class="modal fade" id="addUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="<?= e(CSRF_TOKEN_NAME) ?>" value="<?= e(Session::csrfToken()) ?>">
        <input type="hidden" name="action" value="add">
        <div class="modal-header">
          <h5 class="modal-title"><?= e($lang['add_user']) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2"><label class="form-label"><?= e($lang['username']) ?> *</label><input type="text" name="username" class="form-control" required></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['full_name']) ?> *</label><input type="text" name="full_name" class="form-control" required></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['email']) ?> *</label><input type="email" name="email" class="form-control" required></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['password']) ?> *</label><input type="password" name="password" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Role</label><select name="role" class="form-select"><option value="security"><?= e($lang['role_security']) ?></option><option value="staff"><?= e($lang['role_staff']) ?></option></select></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= e($lang['cancel']) ?></button>
          <button type="submit" class="btn btn-primary"><?= e($lang['save']) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" id="editUserForm">
        <input type="hidden" name="<?= e(CSRF_TOKEN_NAME) ?>" value="<?= e(Session::csrfToken()) ?>">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" id="editId">
        <div class="modal-header">
          <h5 class="modal-title"><?= e($lang['edit_user']) ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2"><label class="form-label"><?= e($lang['username']) ?></label><input type="text" id="editUsername" class="form-control" disabled></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['full_name']) ?> *</label><input type="text" name="full_name" id="editFullName" class="form-control" required></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['email']) ?> *</label><input type="email" name="email" id="editEmail" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Role</label><select name="role" id="editRole" class="form-select"><option value="admin"><?= e($lang['role_admin']) ?></option><option value="security"><?= e($lang['role_security']) ?></option><option value="staff"><?= e($lang['role_staff']) ?></option></select></div>
          <div class="mb-2"><div class="form-check"><input type="checkbox" name="is_active" id="editIsActive" class="form-check-input" value="1"><label class="form-check-label" for="editIsActive"><?= e($lang['is_active']) ?></label></div></div>
          <div class="mb-2"><label class="form-label"><?= e($lang['new_password_optional']) ?></label><input type="password" name="new_password" class="form-control"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= e($lang['cancel']) ?></button>
          <button type="submit" class="btn btn-primary"><?= e($lang['save']) ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('editUserModal').addEventListener('show.bs.modal', function(e) {
  var btn = e.relatedTarget;
  document.getElementById('editId').value = btn.getAttribute('data-id');
  document.getElementById('editUsername').value = btn.getAttribute('data-username') || '';
  document.getElementById('editFullName').value = btn.getAttribute('data-full_name') || '';
  document.getElementById('editEmail').value = btn.getAttribute('data-email') || '';
  document.getElementById('editRole').value = btn.getAttribute('data-role') || 'staff';
  document.getElementById('editIsActive').checked = btn.getAttribute('data-is_active') === '1';
});
$('#usersTable').DataTable({ order: [[0, 'asc']], pageLength: 25 });
</script>
<?php include dirname(__DIR__) . '/includes/layout_footer.php'; ?>
