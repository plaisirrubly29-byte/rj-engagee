<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('history');

$perPage = 40;
$page = max(1, (int) ($_GET['p'] ?? 1));
// Un rôle ne voit que les versions qu'il peut restaurer.
$cond = [];
if (admin_can('pages')) {
    $cond[] = "entity IN ('text', 'page') OR (entity = 'setting' AND entity_key IN ('menus', 'images'))";
}
if (admin_can('settings')) {
    $cond[] = "entity = 'setting'";
}
foreach (array_keys(CMS_CONTENT) as $table) {
    if (admin_can($table)) {
        $cond[] = "(entity = 'content' AND entity_key LIKE '$table:%')";
    }
}
$where = $cond ? implode(' OR ', $cond) : '1 = 0';
$total = (int) db()->query("SELECT COUNT(*) FROM cms_revisions WHERE $where")->fetchColumn();
$rows = db()->query("SELECT r.id, r.label, r.created_at, a.name FROM (SELECT * FROM cms_revisions WHERE $where) r LEFT JOIN admins a ON a.id = r.admin_id ORDER BY r.id DESC LIMIT $perPage OFFSET " . ($page - 1) * $perPage)->fetchAll();

$adminTitle = 'Historique';
$adminActive = 'history';
require __DIR__ . '/_layout_top.php';
?>
<p class="text-secondary">Chaque modification du site garde la version précédente. « Rétablir » remet l’élément dans l’état où il était juste avant la modification indiquée.</p>
<?php if (!$rows): ?><div class="adm-empty"><?= icon('history', 36) ?><p>Aucune modification enregistrée.</p></div><?php endif; ?>
<ul class="adm-rows">
  <?php foreach ($rows as $r): ?>
  <li>
    <span class="adm-row-main"><strong><?= e($r['label']) ?></strong><small><?= e($r['name'] ?? 'Compte supprimé') ?>, <?= e(date('d/m/Y à H:i', strtotime($r['created_at']))) ?></small></span>
    <span class="adm-row-acts"><button class="btn btn-sm btn-outline-secondary" type="button" data-act="revision.restore" data-body='{"id":<?= (int) $r['id'] ?>}' data-confirm="Remettre cet élément dans son état d’avant « <?= e($r['label']) ?> » ?" data-confirm-ok="Rétablir"><?= icon('undo', 16) ?> Rétablir</button></span>
  </li>
  <?php endforeach; ?>
</ul>
<?= admin_pagination($total, $perPage, $page) ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
