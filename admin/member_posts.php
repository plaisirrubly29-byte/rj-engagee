<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_schemas.php';
require_permission('member_posts');

$find = static function (int $id): ?array {
    $stmt = db()->prepare('SELECT * FROM member_posts WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
};
if (is_post()) {
    $p = $find((int) post('id'));
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        flash('danger', empty($_POST) ? 'Fichier trop lourd pour le serveur (limite : ' . ini_get('post_max_size') . ').' : 'Session expirée. Réessayez.');
        redirect('admin/member_posts.php');
    }
    if (!$p) {
        redirect('admin/member_posts.php');
    }
    if (post('do') === 'delete') {
        db()->prepare('DELETE FROM member_posts WHERE id = ?')->execute([$p['id']]);
        member_file_delete($p['file']);
        audit('member_post_delete', $p['title_fr']);
        flash('success', 'Annonce supprimée.');
        redirect('admin/member_posts.php');
    }
    try {
        [$file, $name] = post('do') === 'file' ? member_file_store($_FILES['file'] ?? []) : [null, null];
        db()->prepare('UPDATE member_posts SET file = ?, file_name = ? WHERE id = ?')->execute([$file, $name, $p['id']]);
        member_file_delete($p['file']);
        flash('success', $file ? 'Document joint.' : 'Document retiré.');
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('admin/member_posts.php?edit=' . (int) $p['id']);
}

$adminActive = 'member_posts';
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $p = $find($id);
    if ($id && !$p) {
        redirect('admin/member_posts.php');
    }
    $value = ['status' => $p['status'] ?? 'draft', 'pole' => (string) ($p['pole'] ?? '')];
    foreach (['title', 'body'] as $f) {
        foreach (CMS_LANGS as $lang) {
            $value[$f][$lang] = (string) ($p["{$f}_$lang"] ?? '');
        }
    }
    $adminTitle = $p ? 'Annonce aux membres' : 'Nouvelle annonce';
    $adminActions = '<a class="btn btn-link px-0" href="member_posts.php">← Annonces</a>';
    require __DIR__ . '/_layout_top.php'; ?>
<div data-form="member_post.save" data-extra='<?= e(cms_json(['id' => $id])) ?>' data-fields='<?= e(cms_json(member_post_fields())) ?>' data-value='<?= e(cms_json($value)) ?>'></div>
<section class="adm-card adm-narrow mt-4">
  <h2>Document joint</h2>
  <?php if (!$p): ?><p class="text-secondary mb-0">Enregistrez d’abord l’annonce pour pouvoir joindre un document.</p><?php else: ?>
  <?php if ($p['file']): ?><p><a href="<?= e(base_url('handlers/member_file.php?id=' . $id)) ?>"><?= e((string) $p['file_name']) ?></a></p><?php endif; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="do" value="file">
    <label class="form-label" for="mp-file"><?= $p['file'] ? 'Remplacer le document' : 'Choisir un document' ?></label>
    <input class="form-control mb-2" id="mp-file" type="file" name="file" required accept=".pdf,.docx,.xlsx,.pptx,.jpg,.jpeg,.png">
    <p class="form-text">PDF, Word, Excel, PowerPoint ou image, 12 Mo maximum. Visible uniquement par les membres concernés. Les images placées dans le texte, elles, sont publiques.</p>
    <button class="btn btn-primary">Joindre</button>
  </form>
  <?php if ($p['file']): ?><form method="post" class="mt-2" data-ask="Retirer ce document ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="do" value="unfile"><button class="btn btn-link text-danger px-0">Retirer le document</button></form><?php endif; ?>
  <?php endif; ?>
</section>
    <?php require __DIR__ . '/_layout_bottom.php';
    return;
}

$rows = db()->query('SELECT * FROM member_posts ORDER BY COALESCE(published_at, created_at) DESC, id DESC LIMIT 200')->fetchAll();
$adminTitle = 'Annonces aux membres';
require __DIR__ . '/_layout_top.php';
?>
<p class="text-secondary">Visibles uniquement dans l’espace membre, pour tous ou pour un seul pôle.</p>
<div class="adm-toolbar"><a class="btn btn-primary" href="?edit=0"><?= icon('plus', 18) ?> Nouvelle annonce</a></div>
<?php if (!$rows): ?><div class="adm-empty"><?= icon('news', 36) ?><p>Aucune annonce pour l’instant.</p></div><?php endif; ?>
<ul class="adm-rows">
  <?php foreach ($rows as $r): ?>
  <li>
    <a class="adm-row-main" href="?edit=<?= (int) $r['id'] ?>"><strong><?= e($r['title_fr']) ?></strong><small><?= e(implode(', ', array_filter([$r['pole'] ?: 'Tous les membres', $r['file_name'], time_ago($r['published_at'] ?? $r['created_at'])]))) ?></small></a>
    <span class="adm-row-tags"><?= status_badge($r['status']) ?></span>
    <form class="adm-row-acts" method="post" data-ask="Supprimer « <?= e($r['title_fr']) ?> » et son document ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="do" value="delete"><button class="adm-iconbtn" title="Supprimer" aria-label="Supprimer <?= e($r['title_fr']) ?>"><?= icon('trash', 18) ?></button></form>
  </li>
  <?php endforeach; ?>
</ul>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
