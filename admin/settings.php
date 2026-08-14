<?php
/**
 * Settings - read-only display of application config (admin only)
 */
require_once dirname(__DIR__) . '/includes/init.php';
require_once INCLUDES_PATH . '/Auth.php';
require_once INCLUDES_PATH . '/helpers.php';

Auth::requireAdmin();

$lang = Language::all();

$settings = [
    'APP_NAME'        => defined('APP_NAME') ? APP_NAME : '—',
    'APP_URL'         => defined('APP_URL') ? APP_URL : '—',
    'APP_TIMEZONE'    => defined('APP_TIMEZONE') ? APP_TIMEZONE : '—',
    'SESSION_LIFETIME'=> defined('SESSION_LIFETIME') ? (string) SESSION_LIFETIME . ' ' . ($lang['seconds'] ?? 'sec') : '—',
    'APP_DEBUG'       => defined('APP_DEBUG') ? (APP_DEBUG ? ($lang['yes'] ?? 'Yes') : ($lang['no'] ?? 'No')) : '—',
    'DEFAULT_LANG'    => defined('DEFAULT_LANG') ? DEFAULT_LANG : '—',
    'SUPPORTED_LANGS' => defined('SUPPORTED_LANGS') && is_array(SUPPORTED_LANGS) ? implode(', ', SUPPORTED_LANGS) : '—',
];

$pageTitle = $lang['settings'];
$currentPage = 'settings';
include dirname(__DIR__) . '/includes/layout_admin.php';
?>
<h1 class="page-title"><?= e($lang['settings']) ?></h1>
<p class="text-muted"><?= e($lang['settings_readonly_hint'] ?? 'Current application configuration (read-only). Edit config files to change.') ?></p>
<div class="card">
  <div class="card-body">
    <table class="table table-borderless mb-0">
      <tbody>
        <?php foreach ($settings as $key => $value): ?>
        <tr>
          <th class="text-muted w-25"><?= e($key) ?></th>
          <td><?= e($value) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<div class="mt-4">
  <a href="<?= e(APP_URL) ?>/admin/change_password.php" class="btn btn-outline-primary"><?= e($lang['change_password']) ?></a>
</div>
<?php include dirname(__DIR__) . '/includes/layout_footer.php'; ?>
