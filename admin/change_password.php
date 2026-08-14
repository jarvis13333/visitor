<?php
/**
 * Change password - current user only
 */
require_once dirname(__DIR__) . '/includes/init.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/helpers.php';

Auth::requireLogin();

$pdo = Database::getInstance();
$lang = Language::all();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Session::validateCsrf()) {
        $error = $lang['invalid_csrf'];
    } else {
        $current = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (strlen($newPass) < 6) {
            $error = $lang['password_too_short'];
        } elseif ($newPass !== $confirm) {
            $error = $lang['password_mismatch'];
        } else {
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([Auth::id()]);
            $row = $stmt->fetch();
            if (!$row || !password_verify($current, $row['password_hash'])) {
                $error = $lang['password_wrong'];
            } else {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?')->execute([$hash, Auth::id()]);
                Session::set('flash_message', $lang['password_changed_success']);
                header('Location: ' . APP_URL . '/admin/index.php');
                exit;
            }
        }
    }
}

$pageTitle = $lang['change_password'];
$currentPage = '';
include dirname(__DIR__) . '/includes/layout_admin.php';
?>
<h1 class="page-title"><?= e($lang['change_password']) ?></h1>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="card" style="max-width: 400px;">
  <div class="card-body">
    <form method="post" action="">
      <input type="hidden" name="<?= e(CSRF_TOKEN_NAME) ?>" value="<?= e(Session::csrfToken()) ?>">
      <div class="mb-3">
        <label class="form-label"><?= e($lang['current_password']) ?> *</label>
        <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
      </div>
      <div class="mb-3">
        <label class="form-label"><?= e($lang['new_password']) ?> *</label>
        <input type="password" name="new_password" class="form-control" required minlength="6" autocomplete="new-password">
      </div>
      <div class="mb-3">
        <label class="form-label"><?= e($lang['confirm_password']) ?> *</label>
        <input type="password" name="confirm_password" class="form-control" required minlength="6" autocomplete="new-password">
      </div>
      <button type="submit" class="btn btn-primary"><?= e($lang['save']) ?></button>
      <a href="<?= e(APP_URL) ?>/admin/index.php" class="btn btn-outline-secondary"><?= e($lang['cancel']) ?></a>
    </form>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/layout_footer.php'; ?>
