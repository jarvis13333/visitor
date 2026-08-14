<?php
/**
 * QR Code Scan Page - open camera, scan visitor QR, trigger check-in/checkout
 * Requires login (session check).
 */
require_once __DIR__ . '/includes/init.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/helpers.php';

Auth::requireLogin();

$lang = Language::all();
$pageTitle = $lang['scan_qr'] ?? 'Scan QR Code';
?>
<!DOCTYPE html>
<html lang="<?= e(Language::getCurrent()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(APP_URL) ?>/assets/css/style.css" rel="stylesheet">
  <style>
    #reader { border: 2px solid #0d6efd; border-radius: 8px; overflow: hidden; }
    #reader__scan_region { background: #000; }
    .scan-result { min-height: 120px; }
    .scan-success { background: rgba(25, 135, 84, 0.15); border: 1px solid #198754; }
    .scan-error { background: rgba(220, 53, 69, 0.15); border: 1px solid #dc3545; }
  </style>
</head>
<body class="d-flex flex-column min-vh-100">
  <nav class="navbar navbar-expand navbar-custom shadow-sm">
    <div class="container-fluid">
      <a class="navbar-brand text-body-custom" href="<?= e(APP_URL) ?>/admin/index.php"><?= e(APP_NAME) ?></a>
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link" href="<?= e(APP_URL) ?>/admin/index.php"><?= e($lang['dashboard']) ?></a>
        </li>
        <li class="nav-item">
          <span class="nav-link text-body-custom"><?= e(Auth::user()['full_name'] ?? '') ?></span>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="<?= e(APP_URL) ?>/logout.php"><?= e($lang['logout']) ?></a>
        </li>
      </ul>
    </div>
  </nav>

  <div class="container py-4 flex-grow-1">
    <a href="<?= e(APP_URL) ?>/admin/index.php" class="btn btn-outline-secondary btn-sm mb-3" role="button">
      <span aria-hidden="true">←</span> <?= e($lang['back'] ?? 'Back') ?>
    </a>
    <h1 class="h3 mb-4"><?= e($pageTitle) ?></h1>
    <div class="row">
      <div class="col-lg-6">
        <div class="card mb-3">
          <div class="card-body">
            <div id="reader" class="w-100"></div>
            <div class="mt-2">
              <button type="button" id="btnStop" class="btn btn-outline-danger btn-sm" style="display:none;"><?= e($lang['stop'] ?? 'Stop camera') ?></button>
              <button type="button" id="btnStart" class="btn btn-outline-primary btn-sm"><?= e($lang['start_camera'] ?? 'Start camera') ?></button>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card">
          <div class="card-header"><?= e($lang['scan_result'] ?? 'Scan result') ?></div>
          <div class="card-body scan-result" id="scanResult">
            <p class="text-muted mb-0"><?= e($lang['scan_hint'] ?? 'Point the camera at the visitor QR code.') ?></p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>window.APP_URL = <?= json_encode(rtrim(APP_URL, '/')) ?>; window.SCAN_HINT = <?= json_encode($lang['scan_hint'] ?? 'Point the camera at the visitor QR code.') ?>;</script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
  <script src="<?= e(APP_URL) ?>/js/qr-scanner.js"></script>
</body>
</html>
