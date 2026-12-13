<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$adminTitle = 'Notifications';
$adminActive = 'notifications';

if (isset($_GET['read_all'])) {
    db()->exec('UPDATE notifications SET is_read = 1');
    flash('success', 'Toutes les notifications marquées comme lues.');
    redirect('admin/notifications.php');
}

if (isset($_GET['read'])) {
    $id = (int) $_GET['read'];
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?')->execute([$id]);
    redirect('admin/notifications.php');
}

$rows = db()->query('SELECT * FROM notifications ORDER BY created_at DESC LIMIT 100')->fetchAll();
require __DIR__ . '/_layout_top.php';
?>
<p><a class="btn btn-sm btn-outline-primary" href="?read_all=1">Tout marquer comme lu</a></p>
<div class="table-responsive">
<table class="table table-sm align-middle">
  <thead><tr><th>Date</th><th>Type</th><th>Titre</th><th>Courriel</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $n): ?>
  <tr class="<?= $n['is_read'] ? '' : 'table-warning' ?>">
    <td><?= e($n['created_at']) ?></td>
    <td><?= e($n['type']) ?></td>
    <td><?= e($n['title']) ?><br><small><?= e((string) $n['body']) ?></small></td>
    <td><?= $n['email_sent'] ? 'Envoyé' : e((string) ($n['email_error'] ?: 'Non envoyé')) ?></td>
    <td><?php if (!$n['is_read']): ?><a href="?read=<?= (int) $n['id'] ?>">Lu</a><?php endif; ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
