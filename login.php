<?php
define('VMS_INIT', true);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/Session.php';
require_once __DIR__ . '/includes/Language.php';
require_once __DIR__ . '/includes/Auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/LogService.php';

Session::start();
Language::load();
$lang = Language::all();

if (Auth::check()) {
    redirect(APP_URL . '/admin/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Session::validateCsrf()) {
        $error = $lang['invalid_csrf'];
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($username === '' || $password === '') {
            $error = $lang['login_failed'];
        } else {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare('SELECT id, username, email, password_hash, full_name, role FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password_hash'])) {
                Session::set('user_id', $user['id']);
                Session::set('username', $user['username']);
                Session::set('full_name', $user['full_name']);
                Session::set('user_role', $user['role']);
                Session::set('last_activity', time());
                $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$user['id']]);
                $log = new LogService($pdo);
                $log->log((int)$user['id'], 'login', $user['username'] . ' logged in');
                $r = $_GET['redirect'] ?? '/admin/index.php';
if (is_string($r) && $r !== '' && $r[0] !== '/') $r = '/' . $r;
redirect(APP_URL . $r);
            }
            $error = $lang['login_failed'];
        }
    }
}
$expired = isset($_GET['expired']);
if ($expired) $error = $lang['session_expired'];
?>
<!DOCTYPE html>
<html lang="<?= e(Language::getCurrent()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($lang['login']) ?> - <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(APP_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
  <div class="auth-page">
    <div class="auth-card card">
      <div class="card-body">
        <h1 class="auth-title"><?= e($lang['login']) ?></h1>
        <p class="auth-subtitle"><?= e(APP_NAME) ?></p>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" action="">
              <input type="hidden" name="<?= e(CSRF_TOKEN_NAME) ?>" value="<?= e(Session::csrfToken()) ?>">
              <div class="mb-3">
                <label class="form-label"><?= e($lang['username']) ?></label>
                <input type="text" name="username" class="form-control" required autofocus value="<?= e($_POST['username'] ?? 'admin') ?>">
              </div>
              <div class="mb-3">
                <label class="form-label"><?= e($lang['password']) ?></label>
                <input type="password" name="password" class="form-control" required value="<?= e($_POST['password'] ?? 'Admin@123') ?>">
              </div>
              <button type="submit" class="btn btn-primary w-100"><?= e($lang['login']) ?></button>
            </form>
            <hr class="my-3">
            <div class="text-center">
              <a href="<?= e(APP_URL) ?>/checkin.php" class="btn btn-outline-secondary"><?= e($lang['visitor_entrance'] ?? $lang['visitor_checkin'] ?? 'Visitor Check-in') ?></a>
              <p class="small text-muted mt-2 mb-0"><?= e($lang['visitor_entrance_hint'] ?? 'I am a visitor, no login') ?></p>
            </div>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    (function(){ if(localStorage.getItem('vms_theme')==='dark') document.documentElement.setAttribute('data-theme','dark'); })();
  </script>
</body>
</html>
