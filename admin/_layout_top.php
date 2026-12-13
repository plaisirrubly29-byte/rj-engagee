<?php
declare(strict_types=1);

/** @var string $adminTitle */
/** @var string $adminActive */
$user = admin_user();
$flash = get_flash();
$unread = 0;
try {
    $unread = (int) db()->query('SELECT COUNT(*) FROM notifications WHERE is_read = 0')->fetchColumn();
} catch (Throwable $e) {}

$nav = [
    ['dashboard', 'index.php', 'Tableau de bord'],
    ['memberships', 'memberships.php', 'Adhésions'],
    ['formation_requests', 'formation_requests.php', 'Demandes formations'],
    ['partnerships', 'partnerships.php', 'Partenariats'],
    ['contacts', 'contacts.php', 'Messages'],
    ['formations', 'formations.php', 'Formations'],
    ['projects', 'projects.php', 'Projets'],
    ['news', 'news.php', 'Actualités'],
    ['notifications', 'notifications.php', 'Notifications' . ($unread ? " ($unread)" : '')],
    ['mail_test', 'mail_test.php', 'Test courriel'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($adminTitle ?? 'Admin') ?> — RJE</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(asset('css/style.css')) ?>" rel="stylesheet">
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-sidebar">
    <a class="admin-logo" href="<?= e(base_url('admin/index.php')) ?>"><span class="brand-mark">RJE</span> Admin</a>
    <nav class="admin-nav">
      <?php foreach ($nav as [$key, $href, $label]): ?>
      <a class="<?= ($adminActive ?? '') === $key ? 'active' : '' ?>" href="<?= e(base_url('admin/' . $href)) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="admin-user">
      <div><?= e($user['name'] ?? '') ?></div>
      <small><?= e($user['role'] ?? '') ?></small>
      <a href="<?= e(base_url('admin/logout.php')) ?>">Déconnexion</a>
      <a href="<?= e(base_url('index.php')) ?>" target="_blank">Voir le site</a>
    </div>
  </aside>
  <div class="admin-main">
    <header class="admin-top">
      <h1><?= e($adminTitle ?? 'Admin') ?></h1>
    </header>
    <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <div class="admin-content">
