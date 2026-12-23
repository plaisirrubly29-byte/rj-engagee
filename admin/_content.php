<?php
/** Liste et fiche des contenus éditoriaux. La page appelante définit $content['table'], ['title'], ['new']. */
declare(strict_types=1);
/** @var array $content */
require_once __DIR__ . '/../includes/admin_schemas.php';
$table = $content['table'];
require_permission($table);
$adminActive = $table;

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $row = [];
    if ($id > 0) {
        $stmt = db()->prepare("SELECT * FROM $table WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            flash('warning', 'Ce contenu n’existe plus.');
            redirect("admin/$table.php");
        }
    } elseif ($table === 'news') {
        $row = ['published_at' => date('Y-m-d')];
    }
    $adminTitle = $id ? 'Modifier' : $content['new'];
    $public = $id && $row['status'] === 'published' ? public_url('index.php?' . http_build_query((static fn (string $p, array $q): array => ['page' => $p] + $q)(...match ($table) {
        'news' => ['article', ['id' => $id]],
        'formations' => ['formation', ['id' => $id]],
        'events' => ['event', ['id' => $id]],
        default => ['projects', []],
    }))) : null;
    $adminActions = '<a class="btn btn-link px-0" href="' . e(base_url("admin/$table.php")) . '">← ' . e($content['title']) . '</a>'
        . ($public ? '<a class="btn btn-outline-secondary ms-auto" target="_blank" href="' . e($public) . '">Voir sur le site</a>' : '');
    require __DIR__ . '/_layout_top.php';
    ?>
    <div data-form="content.save" data-extra='<?= e(cms_json(['table' => $table, 'id' => $id])) ?>'
         data-fields='<?= e(cms_json(content_fields($table))) ?>' data-value='<?= e(cms_json(content_form_data($table, $row))) ?>'></div>
    <?php
    require __DIR__ . '/_layout_bottom.php';
    return;
}

$q = trim((string) ($_GET['q'] ?? ''));
$status = in_array($_GET['status'] ?? '', ['draft', 'published', 'archived'], true) ? $_GET['status'] : '';
$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = "CONCAT_WS(' ', title_fr, title_ht, title_en) LIKE ?";
    $params[] = '%' . addcslashes($q, '%_\\') . '%';
}
if ($status !== '') {
    $where[] = 'status = ?';
    $params[] = $status;
}
if (isset($_GET['tr'])) {
    $where[] = "translation_status <> 'complete'";
}
$stmt = db()->prepare("SELECT * FROM $table WHERE " . implode(' AND ', $where) . ' ORDER BY ' . $content['order'] . ' LIMIT 300');
$stmt->execute($params);
$rows = $stmt->fetchAll();
$counts = db()->query("SELECT status, COUNT(*) FROM $table GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

$adminTitle = $content['title'];
require __DIR__ . '/_layout_top.php';
?>
<div class="adm-toolbar">
  <form class="adm-search" role="search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher un titre…" aria-label="Rechercher"></form>
  <a class="btn btn-primary" href="?edit=0"><?= icon('plus', 18) ?> <?= e($content['new']) ?></a>
</div>
<nav class="adm-tabs" aria-label="Filtrer">
  <a href="?"<?= $status === '' && !isset($_GET['tr']) ? ' class="active"' : '' ?>>Tous <span><?= (int) array_sum($counts) ?></span></a>
  <?php foreach (['published' => 'Publiés', 'draft' => 'Brouillons', 'archived' => 'Archivés'] as $s => $label): ?>
  <a href="?status=<?= $s ?>"<?= $status === $s ? ' class="active"' : '' ?>><?= $label ?> <span><?= (int) ($counts[$s] ?? 0) ?></span></a>
  <?php endforeach; ?>
  <a href="?tr=1"<?= isset($_GET['tr']) ? ' class="active"' : '' ?>>À traduire</a>
</nav>
<?php if (!$rows): ?>
<div class="adm-empty"><?= icon('pages', 36) ?><p>Rien à afficher ici.</p><a class="btn btn-primary" href="?edit=0"><?= e($content['new']) ?></a></div>
<?php endif; ?>
<ul class="adm-rows">
  <?php foreach ($rows as $r): $cover = (string) ($r['cover_image'] ?? ''); ?>
  <li>
    <span class="adm-thumb"><?php if ($cover !== ''): ?><img src="<?= e(media_url($cover)) ?>" alt="" loading="lazy"><?php else: ?><?= icon($table === 'news' ? 'news' : ['projects' => 'rocket', 'events' => 'flag'][$table] ?? 'book') ?><?php endif; ?></span>
    <a class="adm-row-main" href="?edit=<?= (int) $r['id'] ?>"><strong><?= e($r['title_fr']) ?></strong><small><?= e($content['meta']($r)) ?></small></a>
    <span class="adm-row-tags"><?= status_badge($r['status']) ?><?php if ($r['translation_status'] !== 'complete'): ?><span class="badge badge-soft badge-soft-warning">Traduction <?= mb_strtolower(status_label($r['translation_status'])) ?></span><?php endif; ?></span>
    <span class="adm-row-acts">
      <?php if (isset($content['link'])): [$href, $label] = $content['link']($r); ?><a class="btn btn-sm btn-outline-secondary" href="<?= e($href) ?>"><?= e($label) ?></a><?php endif; ?>
      <button class="adm-iconbtn" type="button" title="Dupliquer" aria-label="Dupliquer" data-act="content.duplicate" data-body='<?= e(cms_json(['table' => $table, 'id' => (int) $r['id']])) ?>'><?= icon('copy', 18) ?></button>
      <button class="adm-iconbtn" type="button" title="Supprimer" aria-label="Supprimer" data-act="content.delete" data-confirm="Supprimer « <?= e($r['title_fr']) ?> » ?" data-body='<?= e(cms_json(['table' => $table, 'id' => (int) $r['id']])) ?>'><?= icon('trash', 18) ?></button>
    </span>
  </li>
  <?php endforeach; ?>
</ul>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
