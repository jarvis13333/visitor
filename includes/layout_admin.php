<?php
/**
 * Admin layout - sidebar + top navbar (dark mode + language)
 * Expects: $lang, $pageTitle, $currentPage (e.g. 'dashboard','visitors','blacklist','activity_log')
 */
if (!isset($lang)) $lang = Language::all();
if (!isset($pageTitle)) $pageTitle = 'Admin';
$currentPage = $currentPage ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="<?= e(Language::getCurrent()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script>if(localStorage.getItem('vms_theme')==='dark')document.documentElement.setAttribute('data-theme','dark');</script>
  <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <link href="<?= e(APP_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
  <div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar flex-shrink-0">
      <a href="<?= e(APP_URL) ?>/admin/index.php" class="sidebar-brand">
        <?= e(APP_NAME) ?>
      </a>
      <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>" href="<?= e(APP_URL) ?>/admin/index.php"><?= e($lang['dashboard']) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'visitors' ? 'active' : '' ?>" href="<?= e(APP_URL) ?>/admin/visitors.php"><?= e($lang['visitors']) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'scan' ? 'active' : '' ?>" href="<?= e(APP_URL) ?>/scan.php"><?= e($lang['scan_qr'] ?? 'Scan QR') ?></a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'entrance_qr' ? 'active' : '' ?>" href="<?= e(APP_URL) ?>/admin/entrance_qr.php"><?= e($lang['entrance_qr'] ?? 'Entrance QR') ?></a></li>
        <?php if (Auth::canViewBlacklist()): ?>
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'blacklist' ? 'active' : '' ?>" href="<?= e(APP_URL) ?>/admin/blacklist.php"><?= e($lang['blacklist']) ?></a></li>
        <?php endif; ?>
        <?php if (Auth::canViewActivityLog()): ?>
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'activity_log' ? 'active' : '' ?>" href="<?= e(APP_URL) ?>/admin/activity_log.php"><?= e($lang['activity_log']) ?></a></li>
        <?php endif; ?>
        <?php if (Auth::canManageUsers()): ?>
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'users' ? 'active' : '' ?>" href="<?= e(APP_URL) ?>/admin/users.php"><?= e($lang['users']) ?></a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPage === 'settings' ? 'active' : '' ?>" href="<?= e(APP_URL) ?>/admin/settings.php"><?= e($lang['settings']) ?></a></li>
        <?php endif; ?>
        <li class="nav-item"><a class="nav-link" href="<?= e(APP_URL) ?>/logout.php"><?= e($lang['logout']) ?></a></li>
      </ul>
    </div>
    <div class="flex-grow-1 d-flex flex-column min-vh-100">
      <!-- Top Navbar -->
      <nav class="navbar navbar-expand navbar-custom shadow-sm">
        <div class="container-fluid">
          <span class="navbar-text text-body-custom"><?= e($pageTitle) ?></span>
          <ul class="navbar-nav ms-auto">
            <!-- Language -->
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><?= e($lang['language']) ?></a>
              <ul class="dropdown-menu dropdown-menu-end">
                <?php $qEn = array_merge($_GET, ['lang' => 'en']); $qZh = array_merge($_GET, ['lang' => 'zh']); ?>
                <li><a class="dropdown-item" href="?<?= e(http_build_query($qEn)) ?>"><?= e($lang['english']) ?></a></li>
                <li><a class="dropdown-item" href="?<?= e(http_build_query($qZh)) ?>"><?= e($lang['chinese']) ?></a></li>
              </ul>
            </li>
            <!-- Dark mode toggle -->
            <li class="nav-item">
              <button type="button" class="btn btn-outline-secondary btn-sm ms-2" id="themeToggle" title="<?= e($lang['dark_mode']) ?>">
                <span id="themeIcon">🌙</span>
              </button>
            </li>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle text-body-custom" href="#" data-bs-toggle="dropdown"><?= e(Auth::user()['full_name'] ?? '') ?> <small class="text-muted">(<?= e($lang['role_' . (Auth::user()['role'] ?? '')] ?? Auth::user()['role'] ?? '') ?>)</small></a>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="<?= e(APP_URL) ?>/admin/change_password.php"><?= e($lang['change_password']) ?></a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= e(APP_URL) ?>/logout.php"><?= e($lang['logout']) ?></a></li>
              </ul>
            </li>
          </ul>
        </div>
      </nav>
      <main class="vms-main flex-grow-1">
        <?php if (!empty($_SESSION['flash_message'])): ?>
          <div class="alert alert-info alert-dismissible fade show" role="alert">
            <?= e($_SESSION['flash_message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
          <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['flash_error'])): ?>
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= e($lang[$_SESSION['flash_error']] ?? $_SESSION['flash_error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
          <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>
