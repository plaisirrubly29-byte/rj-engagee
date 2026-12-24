<?php
declare(strict_types=1);

/** @var string $adminTitle */
/** @var string $adminActive */
/** @var string|null $adminActions HTML des boutons d'en-tête */
/** @var bool|null $adminBare Plein écran sans menu (éditeur visuel) */
require_once __DIR__ . '/../includes/icons.php';
$user = admin_user();
$flash = get_flash();
$adminCount = static function (string $sql): int {
    try {
        return (int) db()->query($sql)->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
};
$adminPending = static fn (string $table, string $perm): int => admin_can($perm) ? $adminCount("SELECT COUNT(*) FROM $table WHERE status = 'received'") : 0;

$adminNav = [
    '' => [
        ['dashboard', 'index.php', 'Tableau de bord', 'home', 'dashboard', 0],
        ['report', 'report.php', 'Rapport d’activité', 'chart', 'report', 0],
        ['guide', 'guide.php', 'Guide', 'help', 'dashboard', 0],
    ],
    'Site' => [
        ['editor', 'editor.php', 'Éditeur visuel', 'edit', 'pages', 0],
        ['pages', 'pages.php', 'Pages', 'pages', 'pages', 0],
        ['texts', 'texts.php', 'Textes', 'text', 'pages', 0],
        ['lists', 'lists.php', 'Équipe et listes', 'users', 'pages', 0],
        ['menus', 'menus.php', 'Menus', 'menu', 'pages', 0],
        ['media', 'media.php', 'Médias', 'image', 'media', 0],
        ['appearance', 'appearance.php', 'Apparence', 'palette', 'settings', 0],
    ],
    'Contenus' => [
        ['news', 'news.php', 'Actualités', 'news', 'news', 0],
        ['events', 'events.php', 'Événements', 'flag', 'events', 0],
        ['formations', 'formations.php', 'Formations', 'book', 'formations', 0],
        ['projects', 'projects.php', 'Projets', 'rocket', 'projects', 0],
    ],
    'Personnes' => [
        ['members', 'members.php', 'Membres', 'users', 'memberships', 0],
        ['member_posts', 'member_posts.php', 'Annonces aux membres', 'bell', 'member_posts', 0],
    ],
    'Demandes' => [
        ['memberships', 'memberships.php', 'Adhésions', 'user-plus', 'memberships', $adminPending('membership_requests', 'memberships')],
        ['formation_requests', 'formation_requests.php', 'Participation', 'inbox', 'formation_requests', $adminPending('formation_requests', 'formation_requests')],
        ['partnerships', 'partnerships.php', 'Partenariats', 'handshake', 'partnerships', $adminPending('partnership_requests', 'partnerships')],
        ['contacts', 'contacts.php', 'Messages', 'mail', 'contacts', $adminPending('contact_messages', 'contacts')],
        ['donations', 'donations.php', 'Dons', 'heart', 'donations', admin_can('donations') ? $adminCount("SELECT COUNT(*) FROM donations WHERE status = 'declared'") : 0],
        ['newsletter', 'campaigns.php', 'Infolettre', 'news', 'newsletter', 0],
    ],
    'Administration' => [
        ['settings', 'settings.php', 'Réglages', 'settings', 'settings', 0],
        ['users', 'users.php', 'Comptes', 'shield', 'users', 0],
        ['history', 'history.php', 'Historique', 'history', 'history', 0],
        ['audit', 'audit.php', 'Journal', 'log', 'audit', 0],
        ['data', 'data.php', 'Sauvegarde et données', 'download', 'data', 0],
        ['mail_test', 'mail_test.php', 'Test courriel', 'mail', 'settings', 0],
    ],
];
$notifUnread = admin_can('notifications') ? $adminCount('SELECT COUNT(*) FROM notifications WHERE is_read = 0' . notification_filter()) : 0;
$assetV = static fn (string $p): string => e(base_url('assets/' . $p)) . '?v=' . filemtime(__DIR__ . '/../assets/' . $p);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex">
  <title><?= e($adminTitle ?? 'Admin') ?> — RJE</title>
  <link rel="icon" href="<?= e(asset('img/logo-rje.png')) ?>" type="image/png">
  <script nonce="<?= csp_nonce() ?>">try{var t=localStorage.getItem('rje-theme');document.documentElement.dataset.bsTheme=t||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light')}catch(e){}</script>
  <link href="<?= e(cms_font_url('outfit')) ?>" rel="stylesheet">
  <link href="<?= e(asset('vendor/bootstrap.min.css')) ?>?v=5.3.3" rel="stylesheet">
  <link href="<?= $assetV('css/admin.css') ?>" rel="stylesheet">
</head>
<body class="adm<?= empty($adminBare) ? '' : ' adm-bare' ?>">
<script nonce="<?= csp_nonce() ?>">
window.RJE_CFG = <?= json_encode([
    'api' => base_url('admin/api.php'),
    'base' => base_url(''),
    'site' => public_url(''),
    'csrf' => csrf_token(),
    'links' => admin_can('pages') || admin_can('settings') ? cms_link_options() : (object) [],
    'canMedia' => admin_can('media'),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<?php if (empty($adminBare)): ?>
<a class="visually-hidden-focusable adm-skip" href="#contenu">Aller au contenu</a>
<aside class="adm-side" id="adm-side" aria-label="Menu d’administration">
  <div class="adm-brand">
    <a href="<?= e(base_url('admin/index.php')) ?>"><img src="<?= e(asset('img/logo-rje.png')) ?>" alt="RJE" height="38"></a>
    <button class="adm-iconbtn adm-side-close" type="button" data-side-toggle aria-label="Fermer le menu"><?= icon('close') ?></button>
  </div>
  <nav class="adm-nav">
    <?php foreach ($adminNav as $navGroup => $navItems):
      $navItems = array_filter($navItems, static fn (array $navI): bool => admin_can($navI[4]));
      if (!$navItems) { continue; }
    ?>
    <?php if ($navGroup !== ''): ?><p class="adm-nav-group"><?= e($navGroup) ?></p><?php endif; ?>
    <?php foreach ($navItems as [$navKey, $navHref, $navLabel, $navIco, , $navCount]): ?>
    <a href="<?= e(base_url('admin/' . $navHref)) ?>"<?= ($adminActive ?? '') === $navKey ? ' class="active" aria-current="page"' : '' ?>>
      <?= icon($navIco) ?><span><?= e($navLabel) ?></span>
      <?php if ($navCount): ?><span class="adm-count" title="Nouvelles demandes"><?= (int) $navCount ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
</aside>
<div class="adm-scrim" data-side-toggle></div>

<div class="adm-main">
  <header class="adm-top">
    <button class="adm-iconbtn adm-burger" type="button" data-side-toggle aria-controls="adm-side" aria-label="Ouvrir le menu"><?= icon('menu') ?></button>
    <h1><?= e($adminTitle ?? 'Admin') ?></h1>
    <div class="adm-top-tools">
      <a class="adm-iconbtn d-none d-sm-inline-grid" href="<?= e(public_url('index.php')) ?>" target="_blank" title="Voir le site" aria-label="Voir le site"><?= icon('external') ?></a>
      <button class="adm-iconbtn" type="button" data-theme-toggle title="Clair ou sombre" aria-label="Changer de thème clair ou sombre"><?= icon('moon') ?></button>
      <a class="adm-iconbtn adm-bell" href="<?= e(base_url('admin/notifications.php')) ?>" title="Notifications" aria-label="Notifications<?= $notifUnread ? " : $notifUnread non lues" : '' ?>"><?= icon('bell') ?><?php if ($notifUnread): ?><span><?= min(99, $notifUnread) ?></span><?php endif; ?></a>
      <div class="dropdown">
        <button class="adm-avatar" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Mon compte"><?= e(mb_strtoupper(mb_substr((string) ($user['name'] ?? '?'), 0, 1))) ?></button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li class="px-3 py-1"><strong><?= e($user['name'] ?? '') ?></strong><br><small class="text-secondary"><?= e(ADMIN_ROLES[$user['role'] ?? ''][0] ?? '') ?></small></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="<?= e(base_url('admin/profile.php')) ?>">Mon compte et sécurité</a></li>
          <li><a class="dropdown-item" href="<?= e(public_url('index.php')) ?>" target="_blank">Voir le site</a></li>
          <li><form method="post" action="<?= e(base_url('admin/logout.php')) ?>"><?= csrf_field() ?><button class="dropdown-item">Déconnexion</button></form></li>
        </ul>
      </div>
    </div>
  </header>
  <main class="adm-content" id="contenu">
    <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php if (!empty($adminActions)): ?><div class="adm-actions"><?= $adminActions ?></div><?php endif; ?>
<?php endif; ?>
