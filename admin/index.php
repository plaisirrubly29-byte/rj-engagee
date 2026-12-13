<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$adminTitle = 'Tableau de bord';
$adminActive = 'dashboard';

$count = static function (string $sql): int {
    try {
        return (int) db()->query($sql)->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
};

$stats = [
    'Adhésions reçues' => $count("SELECT COUNT(*) FROM membership_requests WHERE status = 'received'"),
    'Demandes formations' => $count("SELECT COUNT(*) FROM formation_requests WHERE status = 'received'"),
    'Partenariats' => $count("SELECT COUNT(*) FROM partnership_requests WHERE status = 'received'"),
    'Messages' => $count("SELECT COUNT(*) FROM contact_messages WHERE status = 'received'"),
    'Notifications non lues' => $count('SELECT COUNT(*) FROM notifications WHERE is_read = 0'),
];

$recent = [];
try {
    $recent = db()->query('SELECT * FROM notifications ORDER BY created_at DESC LIMIT 8')->fetchAll();
} catch (Throwable $e) {}

require __DIR__ . '/_layout_top.php';
?>

<div class="row g-3 mb-4">
  <?php foreach ($stats as $label => $value): ?>
  <div class="col-6 col-lg">
    <div class="stat-card">
      <div class="stat-value"><?= (int) $value ?></div>
      <div class="stat-label"><?= e($label) ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<h2 class="h5 mb-3">Notifications récentes</h2>
<?php if (!$recent): ?>
<p class="text-muted">Aucune notification.</p>
<?php else: ?>
<div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead><tr><th>Date</th><th>Type</th><th>Titre</th><th>Lu</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $n): ?>
      <tr class="<?= $n['is_read'] ? '' : 'table-warning' ?>">
        <td><?= e($n['created_at']) ?></td>
        <td><?= e($n['type']) ?></td>
        <td><?= e($n['title']) ?><br><small class="text-muted"><?= e($n['body']) ?></small></td>
        <td><?= $n['is_read'] ? 'Oui' : 'Non' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
