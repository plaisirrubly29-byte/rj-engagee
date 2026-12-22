<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('notifications');

if (is_post() && verify_csrf($_POST['_csrf'] ?? null)) {
    db()->exec('UPDATE notifications SET is_read = 1 WHERE is_read = 0' . notification_filter());
    flash('success', 'Tout est marqué comme lu.');
    redirect('admin/notifications.php');
}

$adminTitle = 'Notifications';
$adminActive = 'notifications';
$rows = db()->query('SELECT * FROM notifications WHERE 1 = 1' . notification_filter() . ' ORDER BY id DESC LIMIT 100')->fetchAll();
require __DIR__ . '/_layout_top.php';
?>
<?php if ($notifUnread): ?>
<form method="post" class="adm-toolbar"><?= csrf_field() ?><button class="btn btn-outline-secondary ms-auto">Tout marquer comme lu</button></form>
<?php endif; ?>
<?php if (!$rows): ?><div class="adm-empty"><?= icon('bell', 36) ?><p>Aucune notification.</p></div><?php endif; ?>
<section class="adm-card<?= $rows ? '' : ' d-none' ?>"><ul class="adm-list">
  <?php foreach ($rows as $n): ?>
  <li class="<?= $n['is_read'] ? '' : 'is-new' ?>"><a href="<?= e(notification_url($n)) ?>">
    <span><strong><?= e($n['title']) ?></strong><small><?= e((string) $n['body']) ?></small>
    <?php if (!$n['email_sent'] && $n['email_error']): ?><small class="text-danger">Courriel non envoyé : <?= e((string) $n['email_error']) ?></small><?php endif; ?></span>
    <time><?= e(time_ago($n['created_at'])) ?></time>
  </a></li>
  <?php endforeach; ?>
</ul></section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
