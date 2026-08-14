<?php
/**
 * Visitor self check-in (no login required)
 * Form is only shown after opening the entrance QR link (checkin.php?e=CHECKIN_ENTRANCE_TOKEN).
 */
require_once __DIR__ . '/includes/init.php';
require_once INCLUDES_PATH . '/helpers.php';
require_once INCLUDES_PATH . '/MailService.php';
require_once INCLUDES_PATH . '/LogService.php';
require_once INCLUDES_PATH . '/QRHelper.php';

$lang = Language::all();

// Gate: only allow form after "scanning" = opening the entrance QR link with valid token
$entranceToken = trim((string) ($_GET['e'] ?? ''));
if ($entranceToken !== '' && defined('CHECKIN_ENTRANCE_TOKEN') && $entranceToken === CHECKIN_ENTRANCE_TOKEN) {
    Session::set('visitor_entrance_ok', 1);
    $base = rtrim(APP_URL, '/') . '/checkin.php';
    $lang = isset($_GET['lang']) ? '?lang=' . preg_replace('/[^a-z]/', '', $_GET['lang']) : (Language::getCurrent() ? '?lang=' . Language::getCurrent() : '');
    header('Location: ' . $base . $lang);
    exit;
}

$allowedToForm = Session::get('visitor_entrance_ok') === 1;

$pdo = Database::getInstance();
$log = new LogService($pdo);
$mailer = new MailService();
$error = '';
$success = '';
$badgeUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $allowedToForm) {
    if (!Session::validateCsrf()) {
        $error = $lang['invalid_csrf'];
    } else {
        $idNumber = trim($_POST['id_number'] ?? '');
        if ($idNumber === '') {
            $error = ($lang['id_number'] ?? 'ID number') . ' ' . ($lang['required'] ?? 'is required.');
        } else {
            $stmt = $pdo->prepare('SELECT id FROM blacklist WHERE id_number = ? LIMIT 1');
            $stmt->execute([$idNumber]);
            if ($stmt->fetch()) {
                $error = $lang['registration_rejected_blacklist'];
            } else {
                $name = trim($_POST['full_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $company = trim($_POST['company'] ?? '');
                $purpose = trim($_POST['purpose'] ?? '');
                $hostId = !empty($_POST['host_id']) ? (int) $_POST['host_id'] : null;
                $visitDate = trim($_POST['visit_date'] ?? date('Y-m-d'));
                if (!$name || !$email) {
                    $error = ($lang['full_name'] ?? 'Name') . ' & ' . ($lang['email'] ?? 'Email') . ' ' . ($lang['required'] ?? 'are required.');
                } else {
                    $stmt = $pdo->prepare('INSERT INTO visitors (full_name, email, phone, id_number, company, purpose, host_id, visit_date, status, check_in) VALUES (?,?,?,?,?,?,?,?,?, NOW())');
                    $stmt->execute([$name, $email, $phone ?: null, $idNumber, $company ?: null, $purpose ?: null, $hostId, $visitDate, 'checked_in']);
                    $visitorId = (int) $pdo->lastInsertId();
                    $qrData = QRHelper::generateForVisitor($visitorId);
                    $qrLink = QRHelper::getQRImageUrl($qrData['token'], 200);
                    $pdo->prepare('UPDATE visitors SET qr_token = ?, qr_code_link = ? WHERE id = ?')->execute([$qrData['token'], $qrLink, $visitorId]);
                    $badgeUrl = rtrim(APP_URL, '/') . '/badge.php?t=' . urlencode($qrData['token']);
                    $hostName = 'N/A';
                    if ($hostId) {
                        $h = $pdo->prepare('SELECT full_name FROM users WHERE id = ?');
                        $h->execute([$hostId]);
                        $hostName = $h->fetchColumn() ?: 'N/A';
                    }
                    $mailer->sendRegistrationConfirmation($email, $name, $visitDate, $hostName);
                    $log->log(null, 'visitor_checkin', 'Visitor self check-in: ' . $name . ' (' . $email . ')');
                    $success = $lang['checkin_success'] ?? 'Check-in successful. Welcome!';
                    $_POST = [];
                }
            }
        }
    }
}

$hosts = $allowedToForm ? $pdo->query('SELECT id, full_name FROM users WHERE is_active = 1 ORDER BY full_name')->fetchAll() : [];
?>
<!DOCTYPE html>
<html lang="<?= e(Language::getCurrent()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($lang['visitor_checkin'] ?? 'Visitor Check-in') ?> - <?= e(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(APP_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-expand navbar-custom shadow-sm">
    <div class="container-fluid">
      <a class="navbar-brand text-body-custom" href="<?= e(APP_URL) ?>"><?= e(APP_NAME) ?></a>
      <ul class="navbar-nav ms-auto">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><?= e($lang['language']) ?></a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="?lang=en"><?= e($lang['english']) ?></a></li>
            <li><a class="dropdown-item" href="?lang=zh"><?= e($lang['chinese']) ?></a></li>
          </ul>
        </li>
        <li class="nav-item"><a class="nav-link" href="<?= e(APP_URL) ?>/register.php"><?= e($lang['visitor_registration']) ?></a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(APP_URL) ?>/login.php"><?= e($lang['login']) ?></a></li>
      </ul>
    </div>
  </nav>
  <div class="container py-5" style="max-width: 720px;">
    <div class="row justify-content-center">
      <div class="col-lg-12">
        <?php if (!$allowedToForm): ?>
        <div class="card auth-card">
          <div class="card-body p-4">
            <h1 class="auth-title mb-2"><?= e($lang['visitor_checkin'] ?? 'Visitor Check-in') ?></h1>
            <p class="text-muted mb-3"><?= e($lang['scan_first_hint'] ?? 'Point your camera at the entrance QR code.') ?></p>
            <div id="entranceReader" class="border rounded overflow-hidden bg-dark mb-3" style="max-width: 320px; margin: 0 auto;"></div>
            <p id="entranceScanStatus" class="small text-center text-muted mb-0"><?= e($lang['scan_first_sub'] ?? 'After scanning, the form will appear.') ?></p>
            <div class="text-center mt-2">
              <button type="button" id="btnStartEntranceScan" class="btn btn-primary btn-sm"><?= e($lang['start_camera'] ?? 'Start camera') ?></button>
            </div>
          </div>
        </div>
        <script>
        window.CHECKIN_ENTRANCE_TOKEN = <?= json_encode(defined('CHECKIN_ENTRANCE_TOKEN') ? CHECKIN_ENTRANCE_TOKEN : 'entrance') ?>;
        window.CHECKIN_PAGE_URL = <?= json_encode(rtrim(APP_URL, '/') . '/checkin.php') ?>;
        window.CHECKIN_LANG = <?= json_encode(Language::getCurrent() ?: '') ?>;
        </script>
        <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
        <script src="<?= e(APP_URL) ?>/js/entrance-scanner.js"></script>
        <?php else: ?>
        <div class="card auth-card">
          <div class="card-body p-4">
            <h1 class="auth-title mb-1"><?= e($lang['visitor_checkin'] ?? 'Visitor Check-in') ?></h1>
            <p class="auth-subtitle mb-4"><?= e($lang['checkin_subtitle'] ?? 'Fill in below. No login required.') ?></p>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <?php if ($success): ?>
              <div class="alert alert-success">
                <?= e($success) ?>
                <?php if ($badgeUrl): ?>
                  <div class="mt-2">
                    <a href="<?= e($badgeUrl) ?>" class="btn btn-outline-success btn-sm" target="_blank"><?= e($lang['view_my_badge'] ?? 'View my badge') ?></a>
                  </div>
                <?php endif; ?>
              </div>
            <?php else: ?>
            <form method="post">
              <input type="hidden" name="<?= e(CSRF_TOKEN_NAME) ?>" value="<?= e(Session::csrfToken()) ?>">
              <div class="row g-3">
                <div class="col-md-6"><label class="form-label"><?= e($lang['full_name']) ?> *</label><input type="text" name="full_name" class="form-control" required value="<?= e($_POST['full_name'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="form-label"><?= e($lang['email']) ?> *</label><input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="form-label"><?= e($lang['phone']) ?></label><input type="text" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="form-label"><?= e($lang['id_number']) ?> *</label><input type="text" name="id_number" class="form-control" required value="<?= e($_POST['id_number'] ?? '') ?>"></div>
                <div class="col-12"><label class="form-label"><?= e($lang['company']) ?></label><input type="text" name="company" class="form-control" value="<?= e($_POST['company'] ?? '') ?>"></div>
                <div class="col-12"><label class="form-label"><?= e($lang['purpose']) ?></label><input type="text" name="purpose" class="form-control" value="<?= e($_POST['purpose'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="form-label"><?= e($lang['host']) ?></label><select name="host_id" class="form-select"><option value="">--</option><?php foreach ($hosts as $h): ?><option value="<?= (int)$h['id'] ?>" <?= (isset($_POST['host_id']) && $_POST['host_id'] == $h['id']) ? 'selected' : '' ?>><?= e($h['full_name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label"><?= e($lang['visit_date']) ?> *</label><input type="date" name="visit_date" class="form-control" required value="<?= e($_POST['visit_date'] ?? date('Y-m-d')) ?>"></div>
                <div class="col-12"><button type="submit" class="btn btn-primary"><?= e($lang['checkin_submit'] ?? 'Check in') ?></button></div>
              </div>
            </form>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
