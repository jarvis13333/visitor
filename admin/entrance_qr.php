<?php
/**
 * Admin: Entrance QR - print and place at entrance. Visitors scan this to open check-in form.
 */
require_once dirname(__DIR__) . '/includes/init.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/helpers.php';
require_once INCLUDES_PATH . '/QRHelper.php';

Auth::requireLogin();

header('Content-Type: text/html; charset=utf-8');
$lang = Language::all();
$token = defined('CHECKIN_ENTRANCE_TOKEN') ? CHECKIN_ENTRANCE_TOKEN : 'entrance';
$entranceUrl = rtrim(APP_URL, '/') . '/checkin.php?e=' . urlencode($token);
$qrImageUrl = QRHelper::getQRImageUrl($entranceUrl, 280);

$pageTitle = $lang['entrance_qr'] ?? 'Entrance QR';
$currentPage = 'entrance_qr';
include dirname(__DIR__) . '/includes/layout_admin.php';
?>
<h1 class="page-title"><?= e($lang['entrance_qr'] ?? 'Entrance QR Code') ?></h1>
<p class="text-muted"><?= e($lang['entrance_qr_hint'] ?? 'Print this page and place the QR at the entrance. Visitors must scan it to open the check-in form.') ?></p>
<div class="card">
  <div class="card-body text-center">
    <div class="mb-3 d-inline-block" style="background:#fff; padding:12px; border:1px solid #dee2e6; border-radius:8px;">
      <img src="<?= e($qrImageUrl) ?>" alt="Entrance QR" width="280" height="280" style="display:block;">
    </div>
    <p class="small text-muted mb-1"><?= e($lang['entrance_qr_url'] ?? 'Link encoded in QR:') ?></p>
    <code class="d-block mb-3"><?= e($entranceUrl) ?></code>
    <button type="button" class="btn btn-primary no-print" onclick="window.print();"><?= e($lang['print'] ?? 'Print') ?></button>
  </div>
</div>
<style>@media print { .no-print, .sidebar, nav, .btn { display: none !important; } }</style>
<?php include dirname(__DIR__) . '/includes/layout_footer.php'; ?>
